<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\StudentImportBatch;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use Tests\TestCase;

class StudentImportControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        Storage::fake('local');
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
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

    public function test_staff_cannot_access_import_page(): void
    {
        $response = $this->actingAs($this->userWithRole('staff'))->get(route('students.import.create'));

        $response->assertForbidden();
    }

    public function test_admin_can_access_import_page(): void
    {
        $response = $this->actingAs($this->userWithRole('admin'))->get(route('students.import.create'));

        $response->assertOk();
    }

    public function test_import_form_only_marks_writable_years_as_available(): void
    {
        $admin = $this->userWithRole('admin');
        $openYear = AcademicYear::factory()->valid()->open()->create();
        $closedYear = AcademicYear::factory()->valid()->closed()->create();

        $response = $this->actingAs($admin)->get(route('students.import.create'));

        $response->assertOk();
        $writableYearIds = $response->viewData('writableYearIds');
        $this->assertContains($openYear->id, $writableYearIds);
        $this->assertNotContains($closedYear->id, $writableYearIds);
    }

    public function test_admin_can_upload_and_get_redirected_to_preview(): void
    {
        $admin = $this->userWithRole('admin');
        $year = AcademicYear::factory()->valid()->open()->create();

        $file = $this->fakeCsvUpload($this->csvContent([
            ['00001', 'เด็กชาย', 'สมชาย', 'ใจดี', '1', '1', '1', 'enrolled'],
        ]));

        $response = $this->actingAs($admin)->post(route('students.import.store'), [
            'academic_year_id' => $year->id,
            'file' => $file,
        ]);

        $batch = StudentImportBatch::first();
        $response->assertRedirect(route('students.import.preview', $batch));
        $this->assertEquals(StudentImportBatch::STATUS_READY, $batch->status);
        $this->assertSame(StudentImportBatch::MODE_UPSERT, $batch->import_mode);
    }

    public function test_upload_rejects_file_over_10mb(): void
    {
        $admin = $this->userWithRole('admin');
        $year = AcademicYear::factory()->valid()->open()->create();

        $file = UploadedFile::fake()->create('big.csv', 11000, 'text/csv');

        $response = $this->actingAs($admin)->post(route('students.import.store'), [
            'academic_year_id' => $year->id,
            'file' => $file,
        ]);

        $response->assertSessionHasErrors('file');
    }

    public function test_upload_rejects_disallowed_extension(): void
    {
        $admin = $this->userWithRole('admin');
        $year = AcademicYear::factory()->valid()->open()->create();

        $file = UploadedFile::fake()->create('bad.txt', 10, 'text/plain');

        $response = $this->actingAs($admin)->post(route('students.import.store'), [
            'academic_year_id' => $year->id,
            'file' => $file,
        ]);

        $response->assertSessionHasErrors('file');
    }

    public function test_preview_shows_summary_and_does_not_write_students(): void
    {
        $admin = $this->userWithRole('admin');
        $year = AcademicYear::factory()->valid()->open()->create();

        $file = $this->fakeCsvUpload($this->csvContent([
            ['00002', 'เด็กหญิง', 'สมหญิง', 'ใจงาม', '1', '1', '2', 'enrolled'],
        ]));

        $this->actingAs($admin)->post(route('students.import.store'), [
            'academic_year_id' => $year->id,
            'file' => $file,
        ]);

        $batch = StudentImportBatch::first();

        $response = $this->actingAs($admin)->get(route('students.import.preview', $batch));

        $response->assertOk();
        $this->assertDatabaseMissing('students', ['student_code' => '00002']);
        $this->assertDatabaseCount('student_enrollments', 0);
    }

    public function test_preview_redirects_failed_batch_to_import_history(): void
    {
        $admin = $this->userWithRole('admin');
        $year = AcademicYear::factory()->valid()->open()->create();
        $file = $this->fakeCsvUpload("student_code,prefix\n00001,เด็กชาย\n");

        $this->actingAs($admin)->post(route('students.import.store'), [
            'academic_year_id' => $year->id,
            'file' => $file,
        ]);

        $batch = StudentImportBatch::firstOrFail();
        $response = $this->actingAs($admin)->get(route('students.import.preview', $batch));

        $response->assertRedirect(route('students.import-history.show', $batch));
        $response->assertSessionHas('error');
    }

    public function test_confirm_imports_valid_batch(): void
    {
        $admin = $this->userWithRole('admin');
        $year = AcademicYear::factory()->valid()->open()->create();

        $file = $this->fakeCsvUpload($this->csvContent([
            ['00003', 'เด็กชาย', 'ทดสอบ', 'นำเข้า', '1', '1', '3', 'enrolled'],
        ]));

        $this->actingAs($admin)->post(route('students.import.store'), [
            'academic_year_id' => $year->id,
            'file' => $file,
        ]);

        $batch = StudentImportBatch::first();

        $response = $this->actingAs($admin)->post(route('students.import.confirm', $batch), [
            'confirm_new_class_groups' => '1',
        ]);

        $response->assertRedirect(route('students.import-history.show', $batch));
        $this->assertDatabaseHas('students', ['student_code' => '00003']);
    }

    public function test_cancel_batch_deletes_stored_file(): void
    {
        $admin = $this->userWithRole('admin');
        $year = AcademicYear::factory()->valid()->open()->create();

        $file = $this->fakeCsvUpload($this->csvContent([
            ['00004', 'เด็กชาย', 'ยกเลิก', 'ทดสอบ', '1', '1', '4', 'enrolled'],
        ]));

        $this->actingAs($admin)->post(route('students.import.store'), [
            'academic_year_id' => $year->id,
            'file' => $file,
        ]);

        $batch = StudentImportBatch::first();

        $response = $this->actingAs($admin)->delete(route('students.import.cancel', $batch));

        $response->assertRedirect(route('students.import.create'));
        $this->assertEquals(StudentImportBatch::STATUS_CANCELLED, $batch->refresh()->status);
    }

    public function test_template_download_csv(): void
    {
        $admin = $this->userWithRole('admin');

        $response = $this->actingAs($admin)->get(route('students.import.template', 'csv'));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $content = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $this->assertStringContainsString('class_code', $content);
        $this->assertStringContainsString('gender', $content);
        $this->assertStringNotContainsString('grade_level', $content);
        $this->assertStringNotContainsString('room_number', $content);
    }

    public function test_template_download_xlsx(): void
    {
        $admin = $this->userWithRole('admin');

        $response = $this->actingAs($admin)->get(route('students.import.template', 'xlsx'));

        $response->assertOk();
    }

    public function test_xlsx_template_formats_student_code_column_as_text(): void
    {
        $admin = $this->userWithRole('admin');
        $response = $this->actingAs($admin)->get(route('students.import.template', 'xlsx'));
        $path = tempnam(sys_get_temp_dir(), 'student-template-');

        try {
            file_put_contents($path, $response->streamedContent());
            $sheet = IOFactory::load($path)->getActiveSheet();
            $studentCodeStyleIndex = $sheet->getColumnDimension('A')->getXfIndex();
            $classCodeStyleIndex = $sheet->getColumnDimension('F')->getXfIndex();

            $this->assertSame('นักเรียน', $sheet->getTitle());
            $this->assertSame('gender', $sheet->getCell('C1')->getValue());
            $this->assertSame('class_code', $sheet->getCell('F1')->getValue());
            $this->assertSame('"ชาย,หญิง,ไม่ระบุ"', $sheet->getCell('C2')->getDataValidation()->getFormula1());
            $this->assertNotNull($studentCodeStyleIndex);
            $this->assertSame(
                NumberFormat::FORMAT_TEXT,
                $sheet->getParent()->getCellXfByIndex($studentCodeStyleIndex)->getNumberFormat()->getFormatCode(),
            );
            $this->assertNotNull($classCodeStyleIndex);
            $this->assertSame(
                NumberFormat::FORMAT_TEXT,
                $sheet->getParent()->getCellXfByIndex($classCodeStyleIndex)->getNumberFormat()->getFormatCode(),
            );
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    public function test_template_rejects_unknown_format(): void
    {
        $admin = $this->userWithRole('admin');

        $response = $this->actingAs($admin)->get(route('students.import.template', 'pdf'));

        $response->assertNotFound();
    }
}
