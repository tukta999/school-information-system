<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\ClassGroup;
use App\Models\HistoricalEntryWindow;
use App\Models\Personnel;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentEnrollmentControllerTest extends TestCase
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

    public function test_admin_can_add_new_academic_year_enrollment_to_existing_student(): void
    {
        $admin = $this->userWithRole('admin');
        $student = Student::factory()->create();
        $newYear = AcademicYear::factory()->valid()->open()->create();
        $classGroup = ClassGroup::factory()->create(['academic_year_id' => $newYear->id]);

        $response = $this->actingAs($admin)->post(route('students.enrollments.store', $student), [
            'academic_year_id' => $newYear->id,
            'class_group_id' => $classGroup->id,
            'student_number' => 10,
            'status' => StudentEnrollment::STATUS_ENROLLED,
        ]);

        $response->assertRedirect(route('students.show', $student));
        $this->assertDatabaseHas('student_enrollments', [
            'student_id' => $student->id,
            'academic_year_id' => $newYear->id,
            'class_group_id' => $classGroup->id,
            'gender_snapshot' => $student->gender,
        ]);
    }

    public function test_cannot_add_enrollment_for_year_that_already_has_one(): void
    {
        $admin = $this->userWithRole('admin');
        $year = AcademicYear::factory()->valid()->open()->create();
        $classGroup = ClassGroup::factory()->create(['academic_year_id' => $year->id]);
        $enrollment = StudentEnrollment::factory()->create([
            'academic_year_id' => $year->id,
            'class_group_id' => $classGroup->id,
        ]);

        $response = $this->actingAs($admin)->post(route('students.enrollments.store', $enrollment->student), [
            'academic_year_id' => $year->id,
            'class_group_id' => $classGroup->id,
            'student_number' => 11,
            'status' => StudentEnrollment::STATUS_ENROLLED,
        ]);

        $response->assertSessionHasErrors('academic_year_id');
    }

    public function test_staff_cannot_add_enrollment(): void
    {
        $staff = $this->userWithRole('staff');
        $student = Student::factory()->create();
        $year = AcademicYear::factory()->valid()->open()->create();
        $classGroup = ClassGroup::factory()->create(['academic_year_id' => $year->id]);

        $response = $this->actingAs($staff)->post(route('students.enrollments.store', $student), [
            'academic_year_id' => $year->id,
            'class_group_id' => $classGroup->id,
            'student_number' => 1,
            'status' => StudentEnrollment::STATUS_ENROLLED,
        ]);

        $response->assertForbidden();
    }

    public function test_cannot_add_enrollment_for_closed_year_without_window(): void
    {
        $admin = $this->userWithRole('admin');
        $student = Student::factory()->create();
        $year = AcademicYear::factory()->valid()->closed()->create();
        $classGroup = ClassGroup::factory()->create(['academic_year_id' => $year->id]);

        $response = $this->actingAs($admin)->post(route('students.enrollments.store', $student), [
            'academic_year_id' => $year->id,
            'class_group_id' => $classGroup->id,
            'student_number' => 1,
            'status' => StudentEnrollment::STATUS_ENROLLED,
        ]);

        $response->assertSessionHasErrors('academic_year_id');
    }

    public function test_can_add_enrollment_for_closed_year_with_active_window(): void
    {
        $admin = $this->userWithRole('admin');
        Personnel::factory()->create(['user_id' => $admin->id]);
        $student = Student::factory()->create();
        $year = AcademicYear::factory()->valid()->closed()->create();
        $classGroup = ClassGroup::factory()->create(['academic_year_id' => $year->id]);

        $window = HistoricalEntryWindow::factory()->create(['academic_year_id' => $year->id]);
        $window->modules()->create(['module' => 'students']);

        $response = $this->actingAs($admin)->post(route('students.enrollments.store', $student), [
            'academic_year_id' => $year->id,
            'class_group_id' => $classGroup->id,
            'student_number' => 1,
            'status' => StudentEnrollment::STATUS_ENROLLED,
        ]);

        $response->assertRedirect(route('students.show', $student));
        $this->assertDatabaseHas('student_enrollments', [
            'student_id' => $student->id,
            'academic_year_id' => $year->id,
        ]);
    }

    public function test_cannot_add_enrollment_to_inactive_class_group(): void
    {
        $admin = $this->userWithRole('admin');
        $student = Student::factory()->create();
        $year = AcademicYear::factory()->valid()->open()->create();
        $classGroup = ClassGroup::factory()->create([
            'academic_year_id' => $year->id,
            'is_active' => false,
        ]);

        $response = $this->actingAs($admin)->post(route('students.enrollments.store', $student), [
            'academic_year_id' => $year->id,
            'class_group_id' => $classGroup->id,
            'student_number' => 1,
            'status' => StudentEnrollment::STATUS_ENROLLED,
        ]);

        $response->assertSessionHasErrors('class_group_id');
        $this->assertDatabaseMissing('student_enrollments', ['student_id' => $student->id]);
    }

    public function test_cannot_add_enrollment_with_occupied_student_number(): void
    {
        $admin = $this->userWithRole('admin');
        $student = Student::factory()->create();
        $year = AcademicYear::factory()->valid()->open()->create();
        $classGroup = ClassGroup::factory()->create(['academic_year_id' => $year->id]);
        StudentEnrollment::factory()->create([
            'academic_year_id' => $year->id,
            'class_group_id' => $classGroup->id,
            'student_number' => 12,
        ]);

        $response = $this->actingAs($admin)->post(route('students.enrollments.store', $student), [
            'academic_year_id' => $year->id,
            'class_group_id' => $classGroup->id,
            'student_number' => 12,
            'status' => StudentEnrollment::STATUS_ENROLLED,
        ]);

        $response->assertSessionHasErrors('student_number');
        $this->assertDatabaseMissing('student_enrollments', ['student_id' => $student->id]);
    }
}
