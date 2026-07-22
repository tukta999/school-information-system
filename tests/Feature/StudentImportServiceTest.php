<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\ClassGroup;
use App\Models\HistoricalEntryWindow;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\StudentImportBatch;
use App\Models\User;
use App\Services\StudentImportService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StudentImportServiceTest extends TestCase
{
    use RefreshDatabase;

    protected StudentImportService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $this->service = app(StudentImportService::class);
        Storage::fake('local');
    }

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        return $admin;
    }

    private function csvContent(array $rows): string
    {
        $header = "student_code,prefix,first_name,last_name,grade_level,room_number,student_number,status\n";
        $lines = array_map(fn ($row) => implode(',', $row), $rows);

        return $header.implode("\n", $lines)."\n";
    }

    private function fakeCsvUpload(string $content, string $name = 'students.csv'): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'csvtest');
        file_put_contents($path, $content);

        return new UploadedFile($path, $name, 'text/csv', null, true);
    }

    public function test_upload_stores_file_privately_with_uuid_name(): void
    {
        $year = AcademicYear::factory()->valid()->open()->create();
        $admin = $this->admin();

        $file = $this->fakeCsvUpload($this->csvContent([
            ['00001', 'เด็กชาย', 'สมชาย', 'ใจดี', '1', '1', '1', 'enrolled'],
        ]));

        $batch = $this->service->uploadAndValidate($file, $year->id, $admin);

        $this->assertMatchesRegularExpression('#^student-imports/[0-9a-f\-]{36}\.csv$#', $batch->stored_path);
        Storage::disk('local')->assertExists($batch->stored_path);
        $this->assertEquals(64, strlen($batch->checksum_sha256));
    }

    public function test_upload_rejects_xlsm_extension(): void
    {
        $year = AcademicYear::factory()->valid()->open()->create();
        $admin = $this->admin();

        $file = UploadedFile::fake()->create('macro.xlsm', 100, 'application/vnd.ms-excel.sheet.macroEnabled.12');

        $this->expectException(\InvalidArgumentException::class);

        $this->service->uploadAndValidate($file, $year->id, $admin);
    }

    public function test_upload_rejects_exe_file(): void
    {
        $year = AcademicYear::factory()->valid()->open()->create();
        $admin = $this->admin();

        $file = UploadedFile::fake()->create('malware.exe', 100, 'application/x-msdownload');

        $this->expectException(\InvalidArgumentException::class);

        $this->service->uploadAndValidate($file, $year->id, $admin);
    }

    public function test_upload_rejects_php_file_disguised_as_csv_extension(): void
    {
        $year = AcademicYear::factory()->valid()->open()->create();
        $admin = $this->admin();

        $path = tempnam(sys_get_temp_dir(), 'phptest');
        file_put_contents($path, '<?php echo "hi"; ?>');
        $renamed = $path.'.csv';
        rename($path, $renamed);

        $file = new UploadedFile($renamed, 'script.csv', 'application/x-httpd-php', null, true);

        $this->expectException(\InvalidArgumentException::class);

        $this->service->uploadAndValidate($file, $year->id, $admin);
    }

    public function test_upload_rejects_file_over_10mb(): void
    {
        $year = AcademicYear::factory()->valid()->open()->create();
        $admin = $this->admin();

        $file = UploadedFile::fake()->create('big.csv', 10241, 'text/csv');

        $this->expectException(\InvalidArgumentException::class);

        $this->service->uploadAndValidate($file, $year->id, $admin);
    }

    public function test_missing_required_header_marks_batch_failed(): void
    {
        $year = AcademicYear::factory()->valid()->open()->create();
        $admin = $this->admin();

        $content = "student_code,prefix,first_name,last_name\n00001,เด็กชาย,สมชาย,ใจดี\n";
        $file = $this->fakeCsvUpload($content);

        $batch = $this->service->uploadAndValidate($file, $year->id, $admin);

        $this->assertEquals(StudentImportBatch::STATUS_FAILED, $batch->status);
    }

    public function test_duplicate_student_code_in_file_marked_invalid(): void
    {
        $year = AcademicYear::factory()->valid()->open()->create();
        $admin = $this->admin();

        $file = $this->fakeCsvUpload($this->csvContent([
            ['00001', 'เด็กชาย', 'สมชาย', 'ใจดี', '1', '1', '1', 'enrolled'],
            ['00001', 'เด็กชาย', 'สมศักดิ์', 'มั่งมี', '1', '1', '2', 'enrolled'],
        ]));

        $batch = $this->service->uploadAndValidate($file, $year->id, $admin);

        $this->assertEquals(1, $batch->valid_rows);
        $this->assertEquals(1, $batch->invalid_rows);
    }

    public function test_invalid_grade_room_status_marked_invalid(): void
    {
        $year = AcademicYear::factory()->valid()->open()->create();
        $admin = $this->admin();

        $file = $this->fakeCsvUpload($this->csvContent([
            ['00001', 'เด็กชาย', 'สมชาย', 'ใจดี', '9', '1', '1', 'enrolled'],
            ['00002', 'เด็กชาย', 'วิชัย', 'สุขใจ', '1', '150', '1', 'enrolled'],
            ['00003', 'เด็กชาย', 'มานะ', 'ตั้งใจ', '1', '2', '1', 'bogus_status'],
        ]));

        $batch = $this->service->uploadAndValidate($file, $year->id, $admin);

        $this->assertEquals(3, $batch->invalid_rows);
        $this->assertEquals(0, $batch->valid_rows);
    }

    public function test_thai_utf8_names_survive_roundtrip(): void
    {
        $year = AcademicYear::factory()->valid()->open()->create();
        $admin = $this->admin();

        $file = $this->fakeCsvUpload($this->csvContent([
            ['00001', 'เด็กหญิง', 'ณัฐวุฒิ', 'เจริญสุข', '1', '1', '1', 'enrolled'],
        ]));

        $batch = $this->service->uploadAndValidate($file, $year->id, $admin);
        $row = $batch->rows()->first();

        $this->assertSame('ณัฐวุฒิ', $row->normalized_data['first_name']);
        $this->assertSame('เจริญสุข', $row->normalized_data['last_name']);
    }

    public function test_preview_does_not_write_students_or_enrollments(): void
    {
        $year = AcademicYear::factory()->valid()->open()->create();
        $admin = $this->admin();

        $file = $this->fakeCsvUpload($this->csvContent([
            ['00001', 'เด็กชาย', 'สมชาย', 'ใจดี', '1', '1', '1', 'enrolled'],
        ]));

        $batch = $this->service->uploadAndValidate($file, $year->id, $admin);
        $preview = $this->service->preview($batch);

        $this->assertEquals(1, $preview['new_students']);
        $this->assertEquals(0, Student::count());
        $this->assertEquals(0, StudentEnrollment::count());
    }

    public function test_preview_flags_new_class_groups(): void
    {
        $year = AcademicYear::factory()->valid()->open()->create();
        $admin = $this->admin();

        $file = $this->fakeCsvUpload($this->csvContent([
            ['00001', 'เด็กชาย', 'สมชาย', 'ใจดี', '2', '5', '1', 'enrolled'],
        ]));

        $batch = $this->service->uploadAndValidate($file, $year->id, $admin);
        $preview = $this->service->preview($batch);

        $this->assertCount(1, $preview['class_groups_to_create']);
        $this->assertEquals(2, $preview['class_groups_to_create'][0]['grade_level']);
        $this->assertEquals(5, $preview['class_groups_to_create'][0]['room_number']);
    }

    public function test_preview_flags_name_conflict_with_existing_master(): void
    {
        $year = AcademicYear::factory()->valid()->open()->create();
        $admin = $this->admin();

        Student::factory()->create([
            'student_code' => '00001',
            'first_name' => 'สมชาย',
            'last_name' => 'ใจดี',
        ]);

        $file = $this->fakeCsvUpload($this->csvContent([
            ['00001', 'เด็กชาย', 'สมศักดิ์', 'มั่งมี', '1', '1', '1', 'enrolled'],
        ]));

        $batch = $this->service->uploadAndValidate($file, $year->id, $admin);
        $preview = $this->service->preview($batch);

        $this->assertCount(1, $preview['name_conflicts']);
        $this->assertEquals('00001', $preview['name_conflicts'][0]['student_code']);
    }

    public function test_confirm_import_creates_student_and_enrollment_in_transaction(): void
    {
        $year = AcademicYear::factory()->valid()->open()->create();
        $admin = $this->admin();

        $file = $this->fakeCsvUpload($this->csvContent([
            ['00001', 'เด็กชาย', 'สมชาย', 'ใจดี', '1', '1', '1', 'enrolled'],
        ]));

        $batch = $this->service->uploadAndValidate($file, $year->id, $admin);
        $this->service->confirmImport($batch, $admin, ['confirm_new_class_groups' => true]);

        $this->assertDatabaseHas('students', ['student_code' => '00001']);
        $this->assertEquals(1, StudentEnrollment::count());
        $this->assertEquals(StudentImportBatch::STATUS_COMPLETED, $batch->fresh()->status);
    }

    public function test_import_uses_explicit_gender_for_master_and_yearly_snapshot(): void
    {
        $year = AcademicYear::factory()->valid()->open()->create();
        $admin = $this->admin();
        $content = "student_code,prefix,gender,first_name,last_name,class_code,student_number,status\n".
            "00001,เด็กชาย,หญิง,สมใจ,ใจดี,101,1,enrolled\n";

        $batch = $this->service->uploadAndValidate($this->fakeCsvUpload($content), $year->id, $admin);
        $this->service->confirmImport($batch, $admin, ['confirm_new_class_groups' => true]);

        $student = Student::byCode('00001')->firstOrFail();
        $enrollment = $student->enrollments()->where('academic_year_id', $year->id)->firstOrFail();

        $this->assertSame(Student::GENDER_FEMALE, $student->gender);
        $this->assertSame(Student::GENDER_FEMALE, $enrollment->gender_snapshot);
    }

    public function test_confirm_import_requires_confirmation_before_creating_class_group(): void
    {
        $year = AcademicYear::factory()->valid()->open()->create();
        $admin = $this->admin();

        $file = $this->fakeCsvUpload($this->csvContent([
            ['00001', 'เด็กชาย', 'สมชาย', 'ใจดี', '1', '1', '1', 'enrolled'],
        ]));

        $batch = $this->service->uploadAndValidate($file, $year->id, $admin);

        $this->expectException(\InvalidArgumentException::class);

        $this->service->confirmImport($batch, $admin, ['confirm_new_class_groups' => false]);
    }

    public function test_reimport_is_idempotent_and_does_not_duplicate_student(): void
    {
        $year = AcademicYear::factory()->valid()->open()->create();
        $admin = $this->admin();
        ClassGroup::factory()->create(['academic_year_id' => $year->id, 'grade_level' => 1, 'room_number' => 1]);

        $file1 = $this->fakeCsvUpload($this->csvContent([
            ['00001', 'เด็กชาย', 'สมชาย', 'ใจดี', '1', '1', '1', 'enrolled'],
        ]));
        $batch1 = $this->service->uploadAndValidate($file1, $year->id, $admin);
        $this->service->confirmImport($batch1, $admin);

        $file2 = $this->fakeCsvUpload($this->csvContent([
            ['00001', 'เด็กชาย', 'สมชาย', 'ใจดี', '1', '1', '1', 'enrolled'],
        ]));
        $batch2 = $this->service->uploadAndValidate($file2, $year->id, $admin);
        $this->service->confirmImport($batch2, $admin);

        $this->assertEquals(1, Student::where('student_code', '00001')->count());
        $this->assertEquals(1, StudentEnrollment::count());
    }

    public function test_create_only_mode_blocks_an_existing_enrollment(): void
    {
        $year = AcademicYear::factory()->valid()->open()->create();
        $admin = $this->admin();
        $classGroup = ClassGroup::factory()->create(['academic_year_id' => $year->id, 'grade_level' => 1, 'room_number' => 1]);
        $student = Student::factory()->create(['student_code' => '00001']);
        $enrollment = StudentEnrollment::factory()->create([
            'student_id' => $student->id,
            'academic_year_id' => $year->id,
            'class_group_id' => $classGroup->id,
            'student_number' => 1,
        ]);

        $file = $this->fakeCsvUpload($this->csvContent([
            ['00001', 'เด็กชาย', 'ชื่อใหม่', 'นามสกุลใหม่', '1', '1', '2', 'enrolled'],
        ]));
        $batch = $this->service->uploadAndValidate(
            $file,
            $year->id,
            $admin,
            StudentImportBatch::MODE_CREATE_ONLY,
        );

        $preview = $this->service->preview($batch);
        $this->assertCount(1, $preview['mode_conflicts']);
        $this->assertSame(0, $preview['enrollments_to_create']);
        $this->assertSame(1, $preview['enrollments_to_update']);

        try {
            $this->service->confirmImport($batch, $admin);
            $this->fail('Expected create-only mode to reject an existing enrollment.');
        } catch (\InvalidArgumentException) {
            $this->assertSame(StudentImportBatch::STATUS_READY, $batch->fresh()->status);
            $this->assertSame(1, $enrollment->fresh()->student_number);
        }
    }

    public function test_create_only_mode_can_add_an_enrollment_for_existing_master(): void
    {
        $year = AcademicYear::factory()->valid()->open()->create();
        $admin = $this->admin();
        ClassGroup::factory()->create(['academic_year_id' => $year->id, 'grade_level' => 1, 'room_number' => 1]);
        Student::factory()->create(['student_code' => '00001']);

        $file = $this->fakeCsvUpload($this->csvContent([
            ['00001', 'เด็กชาย', 'ชื่อรายปี', 'นามสกุลรายปี', '1', '1', '1', 'enrolled'],
        ]));
        $batch = $this->service->uploadAndValidate(
            $file,
            $year->id,
            $admin,
            StudentImportBatch::MODE_CREATE_ONLY,
        );
        $this->service->confirmImport($batch, $admin);

        $batch->refresh();
        $this->assertSame(0, $batch->new_students);
        $this->assertSame(1, $batch->created_enrollments);
        $this->assertSame(0, $batch->updated_enrollments);
        $this->assertDatabaseHas('student_enrollments', [
            'academic_year_id' => $year->id,
            'first_name_snapshot' => 'ชื่อรายปี',
        ]);
    }

    public function test_update_only_mode_updates_existing_enrollment_without_creating_records(): void
    {
        $year = AcademicYear::factory()->valid()->open()->create();
        $admin = $this->admin();
        $oldClassGroup = ClassGroup::factory()->create(['academic_year_id' => $year->id, 'grade_level' => 1, 'room_number' => 1]);
        $newClassGroup = ClassGroup::factory()->create(['academic_year_id' => $year->id, 'grade_level' => 2, 'room_number' => 1]);
        $student = Student::factory()->create(['student_code' => '00001']);
        $enrollment = StudentEnrollment::factory()->create([
            'student_id' => $student->id,
            'academic_year_id' => $year->id,
            'class_group_id' => $oldClassGroup->id,
            'student_number' => 1,
        ]);

        $file = $this->fakeCsvUpload($this->csvContent([
            ['00001', 'เด็กชาย', 'ชื่อปรับปรุง', 'นามสกุลปรับปรุง', '2', '1', '7', 'enrolled'],
        ]));
        $batch = $this->service->uploadAndValidate(
            $file,
            $year->id,
            $admin,
            StudentImportBatch::MODE_UPDATE_ONLY,
        );

        $preview = $this->service->preview($batch);
        $this->assertEmpty($preview['mode_conflicts']);
        $this->assertSame(0, $preview['enrollments_to_create']);
        $this->assertSame(1, $preview['enrollments_to_update']);

        $this->service->confirmImport($batch, $admin);

        $enrollment->refresh();
        $this->assertSame($newClassGroup->id, $enrollment->class_group_id);
        $this->assertSame(7, $enrollment->student_number);
        $this->assertSame('ชื่อปรับปรุง', $enrollment->first_name_snapshot);
        $this->assertSame(0, $batch->fresh()->created_enrollments);
        $this->assertSame(1, $batch->fresh()->updated_enrollments);
    }

    public function test_update_only_mode_blocks_student_without_year_enrollment(): void
    {
        $year = AcademicYear::factory()->valid()->open()->create();
        $admin = $this->admin();
        ClassGroup::factory()->create(['academic_year_id' => $year->id, 'grade_level' => 1, 'room_number' => 1]);

        $file = $this->fakeCsvUpload($this->csvContent([
            ['00001', 'เด็กชาย', 'นักเรียน', 'คนใหม่', '1', '1', '1', 'enrolled'],
        ]));
        $batch = $this->service->uploadAndValidate(
            $file,
            $year->id,
            $admin,
            StudentImportBatch::MODE_UPDATE_ONLY,
        );

        $this->assertCount(1, $this->service->preview($batch)['mode_conflicts']);

        try {
            $this->service->confirmImport($batch, $admin);
            $this->fail('Expected update-only mode to reject a missing enrollment.');
        } catch (\InvalidArgumentException) {
            $this->assertDatabaseMissing('students', ['student_code' => '00001']);
            $this->assertSame(StudentImportBatch::STATUS_READY, $batch->fresh()->status);
        }
    }

    public function test_historical_import_does_not_overwrite_master_by_default(): void
    {
        $year = AcademicYear::factory()->valid()->open()->create();
        $admin = $this->admin();
        ClassGroup::factory()->create(['academic_year_id' => $year->id, 'grade_level' => 1, 'room_number' => 1]);

        Student::factory()->create([
            'student_code' => '00001',
            'first_name' => 'สมชาย',
            'last_name' => 'ใจดี',
        ]);

        $file = $this->fakeCsvUpload($this->csvContent([
            ['00001', 'เด็กชาย', 'สมศักดิ์', 'มั่งมี', '1', '1', '1', 'enrolled'],
        ]));
        $batch = $this->service->uploadAndValidate($file, $year->id, $admin);
        $this->service->confirmImport($batch, $admin);

        $student = Student::where('student_code', '00001')->first();

        $this->assertSame('สมชาย', $student->first_name);
        $this->assertSame('ใจดี', $student->last_name);

        $enrollment = StudentEnrollment::first();
        $this->assertSame('สมศักดิ์', $enrollment->first_name_snapshot);
        $this->assertSame('มั่งมี', $enrollment->last_name_snapshot);
    }

    public function test_overwrite_master_resolution_updates_student_master(): void
    {
        $year = AcademicYear::factory()->valid()->open()->create();
        $admin = $this->admin();
        ClassGroup::factory()->create(['academic_year_id' => $year->id, 'grade_level' => 1, 'room_number' => 1]);

        Student::factory()->create([
            'student_code' => '00001',
            'first_name' => 'สมชาย',
            'last_name' => 'ใจดี',
        ]);

        $file = $this->fakeCsvUpload($this->csvContent([
            ['00001', 'เด็กชาย', 'สมศักดิ์', 'มั่งมี', '1', '1', '1', 'enrolled'],
        ]));
        $batch = $this->service->uploadAndValidate($file, $year->id, $admin);
        $this->service->confirmImport($batch, $admin, [
            'name_conflict_resolutions' => ['00001' => StudentImportService::RESOLUTION_OVERWRITE_MASTER],
        ]);

        $student = Student::where('student_code', '00001')->first();

        $this->assertSame('สมศักดิ์', $student->first_name);
        $this->assertSame('มั่งมี', $student->last_name);
    }

    public function test_class_group_created_only_after_admin_confirms(): void
    {
        $year = AcademicYear::factory()->valid()->open()->create();
        $admin = $this->admin();

        $file = $this->fakeCsvUpload($this->csvContent([
            ['00001', 'เด็กชาย', 'สมชาย', 'ใจดี', '3', '9', '1', 'enrolled'],
        ]));
        $batch = $this->service->uploadAndValidate($file, $year->id, $admin);

        $this->assertEquals(0, ClassGroup::where('academic_year_id', $year->id)->count());

        $this->service->confirmImport($batch, $admin, ['confirm_new_class_groups' => true]);

        $classGroup = ClassGroup::where('academic_year_id', $year->id)->first();
        $this->assertNotNull($classGroup);
        $this->assertEquals(3, $classGroup->grade_level);
        $this->assertEquals(9, $classGroup->room_number);
        $this->assertEquals('309', $classGroup->class_code);
    }

    public function test_cleanup_deletes_file_but_not_student_or_enrollment_data(): void
    {
        $year = AcademicYear::factory()->valid()->open()->create();
        $admin = $this->admin();
        ClassGroup::factory()->create(['academic_year_id' => $year->id, 'grade_level' => 1, 'room_number' => 1]);

        $file = $this->fakeCsvUpload($this->csvContent([
            ['00001', 'เด็กชาย', 'สมชาย', 'ใจดี', '1', '1', '1', 'enrolled'],
        ]));
        $batch = $this->service->uploadAndValidate($file, $year->id, $admin);
        $storedPath = $batch->stored_path;

        $this->service->confirmImport($batch, $admin);

        Storage::disk('local')->assertMissing($storedPath);
        $this->assertEquals(1, Student::count());
        $this->assertEquals(1, StudentEnrollment::count());
        $this->assertDatabaseHas('student_import_batches', ['id' => $batch->id]);
    }

    public function test_cancel_batch_before_confirm_deletes_file_and_keeps_batch_record(): void
    {
        $year = AcademicYear::factory()->valid()->open()->create();
        $admin = $this->admin();

        $file = $this->fakeCsvUpload($this->csvContent([
            ['00001', 'เด็กชาย', 'สมชาย', 'ใจดี', '1', '1', '1', 'enrolled'],
        ]));
        $batch = $this->service->uploadAndValidate($file, $year->id, $admin);
        $storedPath = $batch->stored_path;

        $this->service->cancelBatch($batch);

        Storage::disk('local')->assertMissing($storedPath);
        $this->assertEquals(StudentImportBatch::STATUS_CANCELLED, $batch->fresh()->status);
        $this->assertEquals(0, Student::count());
    }

    public function test_closed_year_without_window_blocks_import(): void
    {
        $year = AcademicYear::factory()->valid()->closed()->create();
        $admin = $this->admin();

        $file = $this->fakeCsvUpload($this->csvContent([
            ['00001', 'เด็กชาย', 'สมชาย', 'ใจดี', '1', '1', '1', 'enrolled'],
        ]));

        $this->expectException(\InvalidArgumentException::class);

        $this->service->uploadAndValidate($file, $year->id, $admin);
    }

    public function test_closed_year_with_active_students_window_allows_import(): void
    {
        $year = AcademicYear::factory()->valid()->closed()->create();
        $admin = $this->admin();

        $window = HistoricalEntryWindow::factory()->create(['academic_year_id' => $year->id]);
        $window->modules()->create(['module' => 'students']);

        $file = $this->fakeCsvUpload($this->csvContent([
            ['00001', 'เด็กชาย', 'สมชาย', 'ใจดี', '1', '1', '1', 'enrolled'],
        ]));

        $batch = $this->service->uploadAndValidate($file, $year->id, $admin);

        $this->assertEquals(StudentImportBatch::STATUS_READY, $batch->status);
    }

    public function test_admin_without_personnel_record_can_still_import_during_window(): void
    {
        $year = AcademicYear::factory()->valid()->closed()->create();
        $admin = $this->admin();

        $window = HistoricalEntryWindow::factory()->create(['academic_year_id' => $year->id]);
        $window->modules()->create(['module' => 'students']);

        $file = $this->fakeCsvUpload($this->csvContent([
            ['00001', 'เด็กชาย', 'สมชาย', 'ใจดี', '1', '1', '1', 'enrolled'],
        ]));

        $batch = $this->service->uploadAndValidate($file, $year->id, $admin);

        $this->assertEquals(StudentImportBatch::STATUS_READY, $batch->status);
    }

    public function test_staff_cannot_import(): void
    {
        $year = AcademicYear::factory()->valid()->open()->create();
        $staff = User::factory()->create();
        $staff->assignRole('staff');

        $file = $this->fakeCsvUpload($this->csvContent([
            ['00001', 'เด็กชาย', 'สมชาย', 'ใจดี', '1', '1', '1', 'enrolled'],
        ]));

        $this->expectException(\InvalidArgumentException::class);

        $this->service->uploadAndValidate($file, $year->id, $staff);
    }

    public function test_executive_cannot_import(): void
    {
        $year = AcademicYear::factory()->valid()->open()->create();
        $executive = User::factory()->create();
        $executive->assignRole('executive');

        $file = $this->fakeCsvUpload($this->csvContent([
            ['00001', 'เด็กชาย', 'สมชาย', 'ใจดี', '1', '1', '1', 'enrolled'],
        ]));

        $this->expectException(\InvalidArgumentException::class);

        $this->service->uploadAndValidate($file, $year->id, $executive);
    }

    public function test_confirm_rejects_database_number_conflict_without_partial_write(): void
    {
        $year = AcademicYear::factory()->valid()->open()->create();
        $admin = $this->admin();
        $classGroup = ClassGroup::factory()->create(['academic_year_id' => $year->id, 'grade_level' => 1, 'room_number' => 1]);

        // แถวเดิมในระบบครองเลขที่ 2 ของห้องนี้ไปแล้ว ทำให้แถวที่ 2 ในไฟล์ชนกันก่อนเริ่ม Import
        $occupiedStudent = Student::factory()->create(['student_code' => '90000']);
        StudentEnrollment::factory()->create([
            'student_id' => $occupiedStudent->id,
            'academic_year_id' => $year->id,
            'class_group_id' => $classGroup->id,
            'student_number' => 2,
        ]);

        $file = $this->fakeCsvUpload($this->csvContent([
            ['00001', 'เด็กชาย', 'สมชาย', 'ใจดี', '1', '1', '1', 'enrolled'],
            ['00002', 'เด็กชาย', 'วิชัย', 'สุขใจ', '1', '1', '2', 'enrolled'],
        ]));
        $batch = $this->service->uploadAndValidate($file, $year->id, $admin);

        $preview = $this->service->preview($batch);
        $this->assertCount(1, $preview['number_conflicts']);
        $this->assertSame(2, $preview['number_conflicts'][0]['student_number']);

        try {
            $this->service->confirmImport($batch, $admin);
            $this->fail('Expected confirmImport to reject the occupied student number.');
        } catch (\InvalidArgumentException $exception) {
            $this->assertStringContainsString('เลขที่ 2', $exception->getMessage());
        }

        // การตรวจพบก่อน transaction ต้องไม่มีนักเรียนแถวแรกถูก Import ค้างไว้
        $this->assertDatabaseMissing('students', ['student_code' => '00001']);
        $this->assertEquals(StudentImportBatch::STATUS_READY, $batch->fresh()->status);
    }

    public function test_confirm_rejects_failed_batch(): void
    {
        $year = AcademicYear::factory()->valid()->open()->create();
        $admin = $this->admin();
        $file = $this->fakeCsvUpload("student_code,prefix\n00001,เด็กชาย\n");
        $batch = $this->service->uploadAndValidate($file, $year->id, $admin);

        $this->assertSame(StudentImportBatch::STATUS_FAILED, $batch->status);

        try {
            $this->service->confirmImport($batch, $admin);
            $this->fail('Expected a failed batch to be rejected.');
        } catch (\InvalidArgumentException $exception) {
            $this->assertStringContainsString('พร้อมนำเข้า', $exception->getMessage());
        }

        $this->assertDatabaseCount('students', 0);
        $this->assertSame(StudentImportBatch::STATUS_FAILED, $batch->fresh()->status);
    }

    public function test_confirm_rejects_ready_batch_without_valid_rows(): void
    {
        $year = AcademicYear::factory()->valid()->open()->create();
        $admin = $this->admin();
        $file = $this->fakeCsvUpload($this->csvContent([
            ['00001', 'เด็กชาย', 'สมชาย', 'ใจดี', '1', '1', '1', 'enrolled'],
        ]));
        $batch = $this->service->uploadAndValidate($file, $year->id, $admin);
        $batch->rows()->delete();
        $batch->update(['total_rows' => 0, 'valid_rows' => 0, 'invalid_rows' => 0]);

        try {
            $this->service->confirmImport($batch->fresh(), $admin);
            $this->fail('Expected an empty batch to be rejected.');
        } catch (\InvalidArgumentException $exception) {
            $this->assertStringContainsString('ไม่พบข้อมูลนักเรียน', $exception->getMessage());
        }

        $this->assertDatabaseCount('students', 0);
        $this->assertSame(StudentImportBatch::STATUS_READY, $batch->fresh()->status);
    }

    public function test_preview_and_confirm_reject_inactive_class_group(): void
    {
        $year = AcademicYear::factory()->valid()->open()->create();
        $admin = $this->admin();
        ClassGroup::factory()->create([
            'academic_year_id' => $year->id,
            'grade_level' => 1,
            'room_number' => 1,
            'is_active' => false,
        ]);
        $file = $this->fakeCsvUpload($this->csvContent([
            ['00001', 'เด็กชาย', 'สมชาย', 'ใจดี', '1', '1', '1', 'enrolled'],
        ]));
        $batch = $this->service->uploadAndValidate($file, $year->id, $admin);

        $preview = $this->service->preview($batch);
        $this->assertSame('101', $preview['inactive_class_groups'][0]['class_code']);

        try {
            $this->service->confirmImport($batch, $admin);
            $this->fail('Expected an inactive class group to be rejected.');
        } catch (\InvalidArgumentException $exception) {
            $this->assertStringContainsString('101', $exception->getMessage());
        }

        $this->assertDatabaseCount('students', 0);
    }

    public function test_completed_batch_cannot_be_confirmed_again(): void
    {
        $year = AcademicYear::factory()->valid()->open()->create();
        $admin = $this->admin();
        $file = $this->fakeCsvUpload($this->csvContent([
            ['00001', 'เด็กชาย', 'สมชาย', 'ใจดี', '1', '1', '1', 'enrolled'],
        ]));
        $batch = $this->service->uploadAndValidate($file, $year->id, $admin);
        $this->service->confirmImport($batch, $admin, ['confirm_new_class_groups' => true]);

        try {
            $this->service->confirmImport($batch->fresh(), $admin, ['confirm_new_class_groups' => true]);
            $this->fail('Expected a completed batch to be rejected.');
        } catch (\InvalidArgumentException $exception) {
            $this->assertStringContainsString('พร้อมนำเข้า', $exception->getMessage());
        }

        $this->assertDatabaseCount('students', 1);
        $this->assertDatabaseCount('student_enrollments', 1);
    }

    public function test_upload_rejects_year_before_2565(): void
    {
        $year = AcademicYear::create(['year_be' => 2564, 'status' => 'open']);
        $admin = $this->admin();
        $file = $this->fakeCsvUpload($this->csvContent([
            ['00001', 'เด็กชาย', 'สมชาย', 'ใจดี', '1', '1', '1', 'enrolled'],
        ]));

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('พ.ศ. 2565');

        $this->service->uploadAndValidate($file, $year->id, $admin);
    }

    public function test_admin_can_import(): void
    {
        $year = AcademicYear::factory()->valid()->open()->create();
        $admin = $this->admin();

        $file = $this->fakeCsvUpload($this->csvContent([
            ['00001', 'เด็กชาย', 'สมชาย', 'ใจดี', '1', '1', '1', 'enrolled'],
        ]));

        $batch = $this->service->uploadAndValidate($file, $year->id, $admin);

        $this->assertEquals(StudentImportBatch::STATUS_READY, $batch->status);
    }
}
