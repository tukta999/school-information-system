<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\ClassGroup;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\StudentImportBatch;
use App\Models\StudentImportRow;
use App\Models\User;
use App\Services\SpreadsheetReaders\CsvStudentReader;
use App\Services\SpreadsheetReaders\XlsxStudentReader;
use App\Services\StudentImport\StudentImportRowValidator;
use App\Support\UploadSize;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class StudentImportService
{
    public const RESOLUTION_KEEP_EXISTING_MASTER = 'keep_existing_master';

    public const RESOLUTION_OVERWRITE_MASTER = 'overwrite_master';

    private const DISK = 'local';

    private const DIRECTORY = 'student-imports';

    private const ALLOWED_EXTENSIONS = ['xlsx', 'csv'];

    private const ALLOWED_CSV_MIME_TYPES = [
        'text/csv',
        'text/plain',
        'application/csv',
        'text/x-csv',
        'application/vnd.ms-excel',
    ];

    private const ALLOWED_XLSX_MIME_TYPES = [
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/zip',
    ];

    public function __construct(
        private ?AcademicCalendarService $academicCalendarService = null,
        private ?StudentImportRowValidator $rowValidator = null,
    ) {
        $this->academicCalendarService ??= app(AcademicCalendarService::class);
        $this->rowValidator ??= new StudentImportRowValidator;
    }

    public function uploadAndValidate(
        UploadedFile $file,
        int $academicYearId,
        User $actor,
        string $importMode = StudentImportBatch::MODE_UPSERT,
    ): StudentImportBatch {
        $this->authorizeImport($actor);

        if (! in_array($importMode, StudentImportBatch::ALLOWED_IMPORT_MODES, true)) {
            throw new InvalidArgumentException('วิธีนำเข้าข้อมูลนักเรียนไม่ถูกต้อง');
        }

        $year = AcademicYear::validYear()->find($academicYearId);

        if (! $year) {
            throw new InvalidArgumentException(
                'เลือกปีการศึกษาได้ตั้งแต่ พ.ศ. '.AcademicYear::MIN_VALID_YEAR_BE.' ถึง '.AcademicYear::maxValidYearBe().' เท่านั้น'
            );
        }

        $this->assertCanEnter($actor, $year);
        $this->validateFile($file);

        $extension = strtolower($file->getClientOriginalExtension());
        $storedFilename = Str::uuid()->toString().'.'.$extension;

        $storedPath = $file->storeAs(self::DIRECTORY, $storedFilename, self::DISK);

        if (! $storedPath) {
            throw new RuntimeException('Failed to store the import file.');
        }

        $fullPath = Storage::disk(self::DISK)->path($storedPath);
        $checksum = hash_file('sha256', $fullPath);

        $batch = StudentImportBatch::create([
            'academic_year_id' => $year->id,
            'import_mode' => $importMode,
            'original_filename' => $file->getClientOriginalName(),
            'stored_path' => $storedPath,
            'checksum_sha256' => $checksum,
            'file_size_bytes' => $file->getSize(),
            'status' => StudentImportBatch::STATUS_VALIDATING,
            'uploaded_by' => $actor->id,
        ]);

        $this->stageRows($batch, $fullPath, $extension);

        return $batch->fresh();
    }

    /**
     * @return array{
     *     total_rows: int,
     *     valid_rows: int,
     *     invalid_rows: int,
     *     new_students: int,
     *     existing_students: int,
     *     enrollments_to_create: int,
     *     enrollments_to_update: int,
     *     mode_conflicts: array<int, array<string, mixed>>,
     *     name_conflicts: array<int, array<string, mixed>>,
     *     class_groups_to_create: array<int, array{grade_level: int, room_number: int, class_code: string}>,
     *     inactive_class_groups: array<int, array{grade_level: int, room_number: int, class_code: string}>,
     *     number_conflicts: array<int, array<string, mixed>>,
     *     invalid: array<int, array{row_number: int, errors: array<int, string>}>,
     * }
     */
    public function preview(StudentImportBatch $batch): array
    {
        $rows = $batch->rows()->orderBy('row_number')->get();

        $validRows = $rows->where('status', StudentImportRow::STATUS_VALID);
        $invalidRows = $rows->where('status', StudentImportRow::STATUS_INVALID);

        $classGroups = ClassGroup::where('academic_year_id', $batch->academic_year_id)
            ->get()
            ->keyBy(fn (ClassGroup $classGroup) => "{$classGroup->grade_level}-{$classGroup->room_number}");

        $studentCodes = $validRows
            ->map(fn (StudentImportRow $row) => $row->normalized_data['student_code'] ?? null)
            ->filter()
            ->unique()
            ->values();

        $existingStudentsByCode = Student::whereIn('student_code', $studentCodes)
            ->get()
            ->keyBy('student_code');

        $existingEnrollmentsByStudentId = StudentEnrollment::where('academic_year_id', $batch->academic_year_id)
            ->whereIn('student_id', $existingStudentsByCode->pluck('id'))
            ->get()
            ->keyBy('student_id');

        $occupiedNumbers = StudentEnrollment::where('academic_year_id', $batch->academic_year_id)
            ->whereNotNull('student_number')
            ->with('student')
            ->get()
            ->keyBy(fn (StudentEnrollment $enrollment) => "{$enrollment->class_group_id}-{$enrollment->student_number}");

        $classGroupsToCreate = [];
        $inactiveClassGroups = [];
        $numberConflicts = [];
        $nameConflicts = [];
        $modeConflicts = [];
        $newStudents = 0;
        $existingStudentsCount = 0;
        $enrollmentsToCreate = 0;
        $enrollmentsToUpdate = 0;
        $seenClassGroupsToCreate = [];
        $seenInactiveClassGroups = [];

        foreach ($validRows as $row) {
            $data = $row->normalized_data;
            $classKey = "{$data['grade_level']}-{$data['room_number']}";
            $classCode = ClassGroup::formatClassCode($data['grade_level'], $data['room_number']);
            $classGroup = $classGroups->get($classKey);

            if (! $classGroup && ! isset($seenClassGroupsToCreate[$classKey])) {
                $seenClassGroupsToCreate[$classKey] = true;
                $classGroupsToCreate[] = [
                    'grade_level' => $data['grade_level'],
                    'room_number' => $data['room_number'],
                    'class_code' => $classCode,
                ];
            } elseif ($classGroup && ! $classGroup->is_active && ! isset($seenInactiveClassGroups[$classKey])) {
                $seenInactiveClassGroups[$classKey] = true;
                $inactiveClassGroups[] = [
                    'grade_level' => $data['grade_level'],
                    'room_number' => $data['room_number'],
                    'class_code' => $classCode,
                ];
            }

            $existingStudent = $existingStudentsByCode->get($data['student_code']);
            $existingEnrollment = $existingStudent
                ? $existingEnrollmentsByStudentId->get($existingStudent->id)
                : null;

            if (! $existingStudent) {
                $newStudents++;
            } else {
                $existingStudentsCount++;
            }

            if ($existingEnrollment) {
                $enrollmentsToUpdate++;
            } else {
                $enrollmentsToCreate++;
            }

            if ($batch->import_mode === StudentImportBatch::MODE_CREATE_ONLY && $existingEnrollment) {
                $modeConflicts[] = [
                    'row_number' => $row->row_number,
                    'student_code' => $data['student_code'],
                    'reason' => 'นักเรียนมีทะเบียนในปีการศึกษานี้แล้ว',
                ];
            }

            if ($batch->import_mode === StudentImportBatch::MODE_UPDATE_ONLY && ! $existingEnrollment) {
                $modeConflicts[] = [
                    'row_number' => $row->row_number,
                    'student_code' => $data['student_code'],
                    'reason' => 'ยังไม่มีทะเบียนนักเรียนในปีการศึกษานี้',
                ];
            }

            if ($existingStudent && (
                $existingStudent->prefix !== $data['prefix']
                || $existingStudent->gender !== $data['gender']
                || $existingStudent->first_name !== $data['first_name']
                || $existingStudent->last_name !== $data['last_name']
            )) {
                $nameConflicts[] = [
                    'row_number' => $row->row_number,
                    'student_code' => $data['student_code'],
                    'master_name' => "{$existingStudent->prefix}{$existingStudent->first_name} {$existingStudent->last_name}",
                    'file_name' => "{$data['prefix']}{$data['first_name']} {$data['last_name']}",
                    'master_gender' => Student::genderLabel($existingStudent->gender),
                    'file_gender' => Student::genderLabel($data['gender']),
                ];
            }

            if ($data['student_number'] !== null && $classGroup && $classGroup->is_active) {
                $occupied = $occupiedNumbers->get("{$classGroup->id}-{$data['student_number']}");

                if ($occupied && $occupied->student_id !== $existingStudent?->id) {
                    $numberConflicts[] = [
                        'row_number' => $row->row_number,
                        'student_code' => $data['student_code'],
                        'class_code' => $classCode,
                        'student_number' => $data['student_number'],
                        'occupied_student_code' => $occupied->student?->student_code,
                    ];
                }
            }
        }

        return [
            'total_rows' => $rows->count(),
            'valid_rows' => $validRows->count(),
            'invalid_rows' => $invalidRows->count(),
            'new_students' => $newStudents,
            'existing_students' => $existingStudentsCount,
            'enrollments_to_create' => $enrollmentsToCreate,
            'enrollments_to_update' => $enrollmentsToUpdate,
            'mode_conflicts' => $modeConflicts,
            'name_conflicts' => $nameConflicts,
            'class_groups_to_create' => $classGroupsToCreate,
            'inactive_class_groups' => $inactiveClassGroups,
            'number_conflicts' => $numberConflicts,
            'invalid' => $invalidRows->map(fn (StudentImportRow $row) => [
                'row_number' => $row->row_number,
                'errors' => $row->errors ?? [],
            ])->values()->all(),
        ];
    }

    /**
     * ยืนยันการ Import จริง ต้องผ่าน Transaction เดียวทั้งชุด (all-or-nothing)
     *
     * $options:
     * - confirm_new_class_groups (bool) ต้องเป็น true หากมี ClassGroup ที่ยังไม่มีอยู่ในไฟล์ ไม่งั้น throw
     * - name_conflict_resolutions (array<string, string>) map student_code => 'keep_existing_master'|'overwrite_master'
     *   ค่าเริ่มต้นของ student_code ที่ไม่ระบุคือ keep_existing_master
     */
    public function confirmImport(StudentImportBatch $batch, User $actor, array $options = []): StudentImportBatch
    {
        $this->authorizeImport($actor);

        $year = $batch->academicYear;

        if (! $year || ! $year->isValidYear()) {
            throw new InvalidArgumentException(
                'ปีการศึกษาของรายการนำเข้าไม่อยู่ในช่วง พ.ศ. '.AcademicYear::MIN_VALID_YEAR_BE.' ถึง '.AcademicYear::maxValidYearBe()
            );
        }

        $this->assertCanEnter($actor, $year);

        if ($batch->status !== StudentImportBatch::STATUS_READY) {
            throw new InvalidArgumentException('ยืนยันได้เฉพาะรายการนำเข้าที่ตรวจสอบไฟล์สำเร็จและพร้อมนำเข้าเท่านั้น');
        }

        if (! Storage::disk(self::DISK)->exists($batch->stored_path)) {
            throw new InvalidArgumentException('ไม่พบไฟล์ต้นฉบับ กรุณาอัปโหลดไฟล์ใหม่');
        }

        $fullPath = Storage::disk(self::DISK)->path($batch->stored_path);
        $currentChecksum = hash_file('sha256', $fullPath);

        if ($currentChecksum !== $batch->checksum_sha256) {
            throw new InvalidArgumentException('ไฟล์ต้นฉบับถูกเปลี่ยนแปลง กรุณาอัปโหลดไฟล์ใหม่');
        }

        if ($batch->invalid_rows > 0) {
            throw new InvalidArgumentException('ไม่สามารถยืนยันได้ เนื่องจากยังมีแถวข้อมูลที่ไม่ถูกต้อง');
        }

        if ($batch->total_rows < 1 || $batch->valid_rows < 1) {
            throw new InvalidArgumentException('ไม่พบข้อมูลนักเรียนที่พร้อมนำเข้า');
        }

        $nameConflictResolutions = $options['name_conflict_resolutions'] ?? [];
        $confirmNewClassGroups = $options['confirm_new_class_groups'] ?? false;
        $preview = $this->preview($batch);

        if (! empty($preview['mode_conflicts'])) {
            $conflict = $preview['mode_conflicts'][0];
            throw new InvalidArgumentException(
                "แถว {$conflict['row_number']} เลขประจำตัว {$conflict['student_code']} ไม่ตรงกับโหมดนำเข้า: {$conflict['reason']}"
            );
        }

        if (! empty($preview['inactive_class_groups'])) {
            $codes = implode(', ', array_column($preview['inactive_class_groups'], 'class_code'));
            throw new InvalidArgumentException("ไม่สามารถนำเข้าได้ เนื่องจากห้อง {$codes} ปิดใช้งานอยู่");
        }

        if (! empty($preview['number_conflicts'])) {
            $conflict = $preview['number_conflicts'][0];
            throw new InvalidArgumentException(
                "เลขที่ {$conflict['student_number']} ในห้อง {$conflict['class_code']} ถูกใช้งานแล้ว กรุณาแก้ไขไฟล์และอัปโหลดใหม่"
            );
        }

        if (! empty($preview['class_groups_to_create']) && ! $confirmNewClassGroups) {
            throw new InvalidArgumentException('กรุณายืนยันการสร้างห้องเรียนใหม่ก่อนนำเข้า');
        }

        $processingStarted = false;

        try {
            DB::transaction(function () use ($batch, $year, $nameConflictResolutions, $confirmNewClassGroups, &$processingStarted) {
                $lockedBatch = StudentImportBatch::query()->lockForUpdate()->findOrFail($batch->id);

                if ($lockedBatch->status !== StudentImportBatch::STATUS_READY) {
                    throw new InvalidArgumentException('รายการนำเข้านี้ถูกดำเนินการไปแล้ว กรุณารีเฟรชหน้า');
                }

                $lockedBatch->update(['status' => StudentImportBatch::STATUS_IMPORTING]);
                $processingStarted = true;

                $validRows = $lockedBatch->rows()->valid()->orderBy('row_number')->get();

                $newStudentsCount = 0;
                $updatedStudentsCount = 0;
                $createdEnrollmentsCount = 0;
                $updatedEnrollmentsCount = 0;
                $createdClassGroupsCount = 0;
                $classGroupCache = [];

                foreach ($validRows as $row) {
                    $data = $row->normalized_data;

                    $classKey = "{$data['grade_level']}-{$data['room_number']}";

                    if (! isset($classGroupCache[$classKey])) {
                        $classGroup = ClassGroup::where('academic_year_id', $year->id)
                            ->where('grade_level', $data['grade_level'])
                            ->where('room_number', $data['room_number'])
                            ->active()
                            ->first();

                        if (! $classGroup) {
                            $inactiveClassGroupExists = ClassGroup::where('academic_year_id', $year->id)
                                ->where('grade_level', $data['grade_level'])
                                ->where('room_number', $data['room_number'])
                                ->where('is_active', false)
                                ->exists();

                            if ($inactiveClassGroupExists) {
                                $classCode = ClassGroup::formatClassCode($data['grade_level'], $data['room_number']);
                                throw new InvalidArgumentException("ห้อง {$classCode} ปิดใช้งานอยู่");
                            }

                            if (! $confirmNewClassGroups) {
                                throw new InvalidArgumentException(
                                    'ยังไม่มีห้อง '.ClassGroup::formatClassCode($data['grade_level'], $data['room_number']).
                                    ' กรุณายืนยันการสร้างห้องเรียนใหม่ก่อนนำเข้า'
                                );
                            }

                            $classGroup = ClassGroup::create([
                                'academic_year_id' => $year->id,
                                'grade_level' => $data['grade_level'],
                                'room_number' => $data['room_number'],
                                'is_active' => true,
                            ]);

                            $createdClassGroupsCount++;
                        }

                        $classGroupCache[$classKey] = $classGroup;
                    }

                    $classGroup = $classGroupCache[$classKey];

                    $student = Student::byCode($data['student_code'])->lockForUpdate()->first();
                    $enrollment = $student
                        ? StudentEnrollment::where('student_id', $student->id)
                            ->where('academic_year_id', $year->id)
                            ->lockForUpdate()
                            ->first()
                        : null;

                    if ($lockedBatch->import_mode === StudentImportBatch::MODE_CREATE_ONLY && $enrollment) {
                        throw new InvalidArgumentException(
                            "เลขประจำตัว {$data['student_code']} มีทะเบียนในปีการศึกษานี้แล้ว"
                        );
                    }

                    if ($lockedBatch->import_mode === StudentImportBatch::MODE_UPDATE_ONLY && ! $enrollment) {
                        throw new InvalidArgumentException(
                            "เลขประจำตัว {$data['student_code']} ยังไม่มีทะเบียนในปีการศึกษานี้"
                        );
                    }

                    if (! $student) {
                        $student = Student::create([
                            'student_code' => $data['student_code'],
                            'prefix' => $data['prefix'],
                            'gender' => $data['gender'],
                            'first_name' => $data['first_name'],
                            'last_name' => $data['last_name'],
                            'status' => Student::STATUS_ACTIVE,
                        ]);

                        $newStudentsCount++;
                    } else {
                        $resolution = $nameConflictResolutions[$data['student_code']] ?? self::RESOLUTION_KEEP_EXISTING_MASTER;

                        if ($resolution === self::RESOLUTION_OVERWRITE_MASTER && (
                            $student->prefix !== $data['prefix']
                            || $student->gender !== $data['gender']
                            || $student->first_name !== $data['first_name']
                            || $student->last_name !== $data['last_name']
                        )) {
                            $student->update([
                                'prefix' => $data['prefix'],
                                'gender' => $data['gender'],
                                'first_name' => $data['first_name'],
                                'last_name' => $data['last_name'],
                            ]);

                            $updatedStudentsCount++;
                        }
                    }

                    $enrollmentAttributes = [
                        'class_group_id' => $classGroup->id,
                        'student_number' => $data['student_number'],
                        'status' => $data['status'],
                        'prefix_snapshot' => $data['prefix'],
                        'gender_snapshot' => $data['gender'],
                        'first_name_snapshot' => $data['first_name'],
                        'last_name_snapshot' => $data['last_name'],
                    ];

                    if ($enrollment) {
                        $enrollment->update($enrollmentAttributes);
                        $updatedEnrollmentsCount++;
                    } else {
                        StudentEnrollment::create([
                            'student_id' => $student->id,
                            'academic_year_id' => $year->id,
                            ...$enrollmentAttributes,
                        ]);

                        $createdEnrollmentsCount++;
                    }

                    $row->update(['status' => StudentImportRow::STATUS_IMPORTED]);
                }

                $lockedBatch->update([
                    'status' => StudentImportBatch::STATUS_COMPLETED,
                    'new_students' => $newStudentsCount,
                    'updated_students' => $updatedStudentsCount,
                    'created_enrollments' => $createdEnrollmentsCount,
                    'updated_enrollments' => $updatedEnrollmentsCount,
                    'created_class_groups' => $createdClassGroupsCount,
                    'confirmed_at' => $lockedBatch->confirmed_at ?? now(),
                    'completed_at' => now(),
                    'failure_message' => null,
                ]);
            });
        } catch (Throwable $e) {
            if ($processingStarted) {
                $batch->refresh()->update([
                    'status' => StudentImportBatch::STATUS_FAILED,
                    'failure_message' => 'การนำเข้าล้มเหลวและไม่มีข้อมูลบางส่วนถูกบันทึก',
                ]);
            }

            if ($e instanceof QueryException) {
                throw new InvalidArgumentException('ข้อมูลชนกับรายการที่มีอยู่ในระบบ กรุณาตรวจสอบเลขประจำตัวและเลขที่แล้วอัปโหลดใหม่', 0, $e);
            }

            throw $e;
        }

        $this->deleteStoredFile($batch);

        return $batch->fresh();
    }

    public function cancelBatch(StudentImportBatch $batch): StudentImportBatch
    {
        if (in_array($batch->status, [StudentImportBatch::STATUS_IMPORTING, StudentImportBatch::STATUS_COMPLETED], true)) {
            throw new InvalidArgumentException('Cannot cancel a batch that is already importing or completed.');
        }

        $batch->update(['status' => StudentImportBatch::STATUS_CANCELLED]);
        $this->deleteStoredFile($batch);

        return $batch->fresh();
    }

    private function stageRows(StudentImportBatch $batch, string $fullPath, string $extension): void
    {
        try {
            $reader = $extension === 'csv' ? new CsvStudentReader : new XlsxStudentReader;
            $data = $reader->read($fullPath);

            $headerErrors = $this->rowValidator->validateHeaders($data['headers']);

            if (! empty($headerErrors)) {
                $batch->update([
                    'status' => StudentImportBatch::STATUS_FAILED,
                    'failure_message' => implode(' ', $headerErrors),
                ]);

                return;
            }

            if (empty($data['rows'])) {
                $batch->update([
                    'status' => StudentImportBatch::STATUS_FAILED,
                    'failure_message' => 'ไม่พบแถวข้อมูลนักเรียนในไฟล์',
                ]);

                return;
            }

            $validated = $this->rowValidator->validateRows($data['rows']);

            $totalRows = 0;
            $validRowsCount = 0;
            $invalidRowsCount = 0;

            foreach ($validated as $rowNumber => $result) {
                $totalRows++;
                $isValid = empty($result['errors']);

                if ($isValid) {
                    $validRowsCount++;
                } else {
                    $invalidRowsCount++;
                }

                StudentImportRow::create([
                    'student_import_batch_id' => $batch->id,
                    'row_number' => $rowNumber,
                    'raw_data' => $data['rows'][$rowNumber],
                    'normalized_data' => $result['normalized'],
                    'status' => $isValid ? StudentImportRow::STATUS_VALID : StudentImportRow::STATUS_INVALID,
                    'errors' => empty($result['errors']) ? null : $result['errors'],
                ]);
            }

            $batch->update([
                'status' => StudentImportBatch::STATUS_READY,
                'total_rows' => $totalRows,
                'valid_rows' => $validRowsCount,
                'invalid_rows' => $invalidRowsCount,
            ]);
        } catch (Throwable $e) {
            report($e);

            $batch->update([
                'status' => StudentImportBatch::STATUS_FAILED,
                'failure_message' => 'ไม่สามารถอ่านไฟล์ที่อัปโหลดได้ กรุณาตรวจสอบรูปแบบไฟล์',
            ]);
        }
    }

    private function validateFile(UploadedFile $file): void
    {
        $extension = strtolower($file->getClientOriginalExtension());

        if (! in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            throw new InvalidArgumentException('รองรับเฉพาะไฟล์ .xlsx และ .csv');
        }

        $mimeType = $file->getMimeType();
        $allowedMimeTypes = $extension === 'csv' ? self::ALLOWED_CSV_MIME_TYPES : self::ALLOWED_XLSX_MIME_TYPES;

        if (! in_array($mimeType, $allowedMimeTypes, true)) {
            throw new InvalidArgumentException('ชนิดไฟล์ไม่ถูกต้อง กรุณาใช้ไฟล์ .xlsx หรือ .csv จากแม่แบบของระบบ');
        }

        if ((int) $file->getSize() > UploadSize::maxBytesFor(UploadSize::DOCUMENT)) {
            $maxMegabytes = UploadSize::maxMegabytesFor(UploadSize::DOCUMENT);

            throw new InvalidArgumentException("ไฟล์ต้องมีขนาดไม่เกิน {$maxMegabytes} MB");
        }
    }

    private function assertCanEnter(User $actor, AcademicYear $year): void
    {
        // Import เป็นงานบริหาร ไม่ตรวจ Personnel/Unit scope ของผู้ทำ Import (ตามสเปค)
        if (! $this->academicCalendarService->canEnterHistoricalData($actor, $year->id, null, 'students', bypassScope: true)) {
            throw new InvalidArgumentException('ปีการศึกษานี้ปิดรับข้อมูลและไม่มีรอบกรอกข้อมูลย้อนหลังที่ใช้งานได้');
        }
    }

    private function authorizeImport(User $actor): void
    {
        if (! $actor->can('students.import')) {
            throw new InvalidArgumentException('ไม่มีสิทธิ์นำเข้าข้อมูลนักเรียน');
        }
    }

    private function deleteStoredFile(StudentImportBatch $batch): void
    {
        if ($batch->stored_path && Storage::disk(self::DISK)->exists($batch->stored_path)) {
            Storage::disk(self::DISK)->delete($batch->stored_path);
        }
    }
}
