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

    private const MAX_FILE_SIZE_BYTES = 10 * 1024 * 1024;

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
        $this->rowValidator ??= new StudentImportRowValidator();
    }

    public function uploadAndValidate(UploadedFile $file, int $academicYearId, User $actor): StudentImportBatch
    {
        $this->authorizeImport($actor);

        $year = AcademicYear::find($academicYearId);

        if (! $year) {
            throw new InvalidArgumentException('The selected academic year does not exist.');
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
     *     name_conflicts: array<int, array<string, mixed>>,
     *     class_groups_to_create: array<int, array{grade_level: int, room_number: int}>,
     *     invalid: array<int, array{row_number: int, errors: array<int, string>}>,
     * }
     */
    public function preview(StudentImportBatch $batch): array
    {
        $rows = $batch->rows()->orderBy('row_number')->get();

        $validRows = $rows->where('status', StudentImportRow::STATUS_VALID);
        $invalidRows = $rows->where('status', StudentImportRow::STATUS_INVALID);

        $existingClassGroupKeys = ClassGroup::where('academic_year_id', $batch->academic_year_id)
            ->get(['grade_level', 'room_number'])
            ->map(fn (ClassGroup $classGroup) => "{$classGroup->grade_level}-{$classGroup->room_number}")
            ->all();

        $classGroupsToCreate = [];
        $nameConflicts = [];
        $newStudents = 0;
        $existingStudents = 0;
        $seenCodes = [];

        foreach ($validRows as $row) {
            $data = $row->normalized_data;
            $classKey = "{$data['grade_level']}-{$data['room_number']}";

            if (! in_array($classKey, $existingClassGroupKeys, true) && ! isset($seenCodes['__class__'.$classKey])) {
                $seenCodes['__class__'.$classKey] = true;
                $classGroupsToCreate[] = [
                    'grade_level' => $data['grade_level'],
                    'room_number' => $data['room_number'],
                ];
            }

            $existingStudent = Student::byCode($data['student_code'])->first();

            if (! $existingStudent) {
                $newStudents++;

                continue;
            }

            $existingStudents++;

            if (
                $existingStudent->prefix !== $data['prefix']
                || $existingStudent->first_name !== $data['first_name']
                || $existingStudent->last_name !== $data['last_name']
            ) {
                $nameConflicts[] = [
                    'row_number' => $row->row_number,
                    'student_code' => $data['student_code'],
                    'master_name' => "{$existingStudent->prefix}{$existingStudent->first_name} {$existingStudent->last_name}",
                    'file_name' => "{$data['prefix']}{$data['first_name']} {$data['last_name']}",
                ];
            }
        }

        return [
            'total_rows' => $rows->count(),
            'valid_rows' => $validRows->count(),
            'invalid_rows' => $invalidRows->count(),
            'new_students' => $newStudents,
            'existing_students' => $existingStudents,
            'name_conflicts' => $nameConflicts,
            'class_groups_to_create' => $classGroupsToCreate,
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

        if (! $year) {
            throw new InvalidArgumentException('The academic year for this batch no longer exists.');
        }

        $this->assertCanEnter($actor, $year);

        if (! in_array($batch->status, [StudentImportBatch::STATUS_READY, StudentImportBatch::STATUS_FAILED], true)) {
            throw new InvalidArgumentException('Only a batch in ready status can be confirmed.');
        }

        $fullPath = Storage::disk(self::DISK)->path($batch->stored_path);

        if (Storage::disk(self::DISK)->exists($batch->stored_path)) {
            $currentChecksum = hash_file('sha256', $fullPath);

            if ($currentChecksum !== $batch->checksum_sha256) {
                throw new InvalidArgumentException('The import file checksum no longer matches. Re-upload the file.');
            }
        }

        if ($batch->invalid_rows > 0) {
            throw new InvalidArgumentException('Cannot confirm a batch that still has invalid rows.');
        }

        $nameConflictResolutions = $options['name_conflict_resolutions'] ?? [];
        $confirmNewClassGroups = $options['confirm_new_class_groups'] ?? false;

        try {
            DB::transaction(function () use ($batch, $year, $actor, $nameConflictResolutions, $confirmNewClassGroups) {
                $batch->update(['status' => StudentImportBatch::STATUS_IMPORTING]);

                $validRows = $batch->rows()->valid()->orderBy('row_number')->get();

                $newStudentsCount = 0;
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
                            ->first();

                        if (! $classGroup) {
                            if (! $confirmNewClassGroups) {
                                throw new InvalidArgumentException(
                                    "Class group for grade {$data['grade_level']} room {$data['room_number']} does not exist. ".
                                    'Admin must confirm creation of new class groups before importing.'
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

                    $student = Student::byCode($data['student_code'])->first();

                    if (! $student) {
                        $student = Student::create([
                            'student_code' => $data['student_code'],
                            'prefix' => $data['prefix'],
                            'first_name' => $data['first_name'],
                            'last_name' => $data['last_name'],
                            'status' => Student::STATUS_ACTIVE,
                        ]);

                        $newStudentsCount++;
                    } else {
                        $resolution = $nameConflictResolutions[$data['student_code']] ?? self::RESOLUTION_KEEP_EXISTING_MASTER;

                        if ($resolution === self::RESOLUTION_OVERWRITE_MASTER) {
                            $student->update([
                                'prefix' => $data['prefix'],
                                'first_name' => $data['first_name'],
                                'last_name' => $data['last_name'],
                            ]);
                        }
                    }

                    $enrollment = StudentEnrollment::where('student_id', $student->id)
                        ->where('academic_year_id', $year->id)
                        ->first();

                    $enrollmentAttributes = [
                        'class_group_id' => $classGroup->id,
                        'student_number' => $data['student_number'],
                        'status' => $data['status'],
                        'prefix_snapshot' => $data['prefix'],
                        'first_name_snapshot' => $data['first_name'],
                        'last_name_snapshot' => $data['last_name'],
                    ];

                    if ($enrollment) {
                        $enrollment->update($enrollmentAttributes);
                    } else {
                        StudentEnrollment::create([
                            'student_id' => $student->id,
                            'academic_year_id' => $year->id,
                            ...$enrollmentAttributes,
                        ]);
                    }

                    $updatedEnrollmentsCount++;

                    $row->update(['status' => StudentImportRow::STATUS_IMPORTED]);
                }

                $batch->update([
                    'status' => StudentImportBatch::STATUS_COMPLETED,
                    'new_students' => $newStudentsCount,
                    'updated_enrollments' => $updatedEnrollmentsCount,
                    'created_class_groups' => $createdClassGroupsCount,
                    'confirmed_at' => $batch->confirmed_at ?? now(),
                    'completed_at' => now(),
                ]);
            });
        } catch (Throwable $e) {
            $batch->update([
                'status' => StudentImportBatch::STATUS_FAILED,
                'failure_message' => 'Import failed: see row-level errors.',
            ]);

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
            $reader = $extension === 'csv' ? new CsvStudentReader() : new XlsxStudentReader();
            $data = $reader->read($fullPath);

            $headerErrors = $this->rowValidator->validateHeaders($data['headers']);

            if (! empty($headerErrors)) {
                $batch->update([
                    'status' => StudentImportBatch::STATUS_FAILED,
                    'failure_message' => 'Import failed: invalid file header.',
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
            $batch->update([
                'status' => StudentImportBatch::STATUS_FAILED,
                'failure_message' => 'Import failed: unable to read the uploaded file.',
            ]);
        }
    }

    private function validateFile(UploadedFile $file): void
    {
        $extension = strtolower($file->getClientOriginalExtension());

        if (! in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            throw new InvalidArgumentException('Only .xlsx and .csv files are supported.');
        }

        $mimeType = $file->getMimeType();
        $allowedMimeTypes = $extension === 'csv' ? self::ALLOWED_CSV_MIME_TYPES : self::ALLOWED_XLSX_MIME_TYPES;

        if (! in_array($mimeType, $allowedMimeTypes, true)) {
            throw new InvalidArgumentException("File MIME type '{$mimeType}' is not allowed.");
        }

        if ($file->getSize() > self::MAX_FILE_SIZE_BYTES) {
            throw new InvalidArgumentException('File size exceeds the maximum allowed size of 10 MB.');
        }
    }

    private function assertCanEnter(User $actor, AcademicYear $year): void
    {
        // Import เป็นงานบริหาร ไม่ตรวจ Personnel/Unit scope ของผู้ทำ Import (ตามสเปค)
        if (! $this->academicCalendarService->canEnterHistoricalData($actor, $year->id, null, 'students', bypassScope: true)) {
            throw new InvalidArgumentException('Student data cannot be entered for this academic year at this time.');
        }
    }

    private function authorizeImport(User $actor): void
    {
        if (! $actor->can('students.import')) {
            throw new InvalidArgumentException('You do not have permission to import students.');
        }
    }

    private function deleteStoredFile(StudentImportBatch $batch): void
    {
        if ($batch->stored_path && Storage::disk(self::DISK)->exists($batch->stored_path)) {
            Storage::disk(self::DISK)->delete($batch->stored_path);
        }
    }
}
