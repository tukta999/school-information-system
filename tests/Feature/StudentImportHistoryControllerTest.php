<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\StudentImportBatch;
use App\Models\StudentImportRow;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentImportHistoryControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    public function test_staff_cannot_view_import_history(): void
    {
        $response = $this->actingAs($this->userWithRole('staff'))->get(route('students.import-history.index'));

        $response->assertForbidden();
    }

    public function test_executive_cannot_view_import_history(): void
    {
        $response = $this->actingAs($this->userWithRole('executive'))->get(route('students.import-history.index'));

        $response->assertForbidden();
    }

    public function test_admin_can_view_import_history_list(): void
    {
        $admin = $this->userWithRole('admin');
        $year = AcademicYear::factory()->open()->create();

        StudentImportBatch::create([
            'academic_year_id' => $year->id,
            'original_filename' => 'students.csv',
            'stored_path' => 'student-imports/secret-uuid.csv',
            'checksum_sha256' => str_repeat('a', 64),
            'file_size_bytes' => 100,
            'status' => StudentImportBatch::STATUS_COMPLETED,
            'uploaded_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->get(route('students.import-history.index'));

        $response->assertOk();
        $response->assertSee('students.csv');
    }

    public function test_show_does_not_expose_stored_path(): void
    {
        $admin = $this->userWithRole('admin');
        $year = AcademicYear::factory()->open()->create();

        $batch = StudentImportBatch::create([
            'academic_year_id' => $year->id,
            'original_filename' => 'students.csv',
            'stored_path' => 'student-imports/super-secret-path.csv',
            'checksum_sha256' => str_repeat('b', 64),
            'file_size_bytes' => 100,
            'status' => StudentImportBatch::STATUS_COMPLETED,
            'uploaded_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->get(route('students.import-history.show', $batch));

        $response->assertOk();
        $response->assertDontSee('super-secret-path');
        $response->assertDontSee('student-imports/');
    }

    public function test_legacy_batch_uses_original_aggregate_metric_label(): void
    {
        $admin = $this->userWithRole('admin');
        $year = AcademicYear::factory()->open()->create();
        $batch = StudentImportBatch::create([
            'academic_year_id' => $year->id,
            'result_metrics_version' => StudentImportBatch::RESULT_METRICS_LEGACY,
            'original_filename' => 'legacy.csv',
            'stored_path' => 'student-imports/legacy.csv',
            'checksum_sha256' => str_repeat('d', 64),
            'file_size_bytes' => 100,
            'status' => StudentImportBatch::STATUS_COMPLETED,
            'uploaded_by' => $admin->id,
            'new_students' => 2,
            'updated_enrollments' => 5,
        ]);

        $response = $this->actingAs($admin)->get(route('students.import-history.show', $batch));

        $response->assertOk()
            ->assertSee('นักเรียนใหม่ / ทะเบียนที่ประมวลผล')
            ->assertDontSee('ทะเบียนที่สร้าง / อัปเดต');
    }

    public function test_show_displays_row_level_errors_for_failed_batch(): void
    {
        $admin = $this->userWithRole('admin');
        $year = AcademicYear::factory()->open()->create();

        $batch = StudentImportBatch::create([
            'academic_year_id' => $year->id,
            'original_filename' => 'students.csv',
            'stored_path' => 'student-imports/x.csv',
            'checksum_sha256' => str_repeat('c', 64),
            'file_size_bytes' => 100,
            'status' => StudentImportBatch::STATUS_FAILED,
            'uploaded_by' => $admin->id,
            'invalid_rows' => 1,
        ]);

        $batch->rows()->create([
            'row_number' => 2,
            'raw_data' => ['student_code' => ''],
            'normalized_data' => null,
            'status' => StudentImportRow::STATUS_INVALID,
            'errors' => ['student_code is required.'],
        ]);

        $response = $this->actingAs($admin)->get(route('students.import-history.show', $batch));

        $response->assertOk();
        $response->assertSee('student_code is required.');
    }
}
