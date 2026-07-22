<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\ClassGroup;
use App\Models\Student;
use App\Models\StudentEnrollment;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_code_preserves_leading_zeros(): void
    {
        $student = Student::factory()->create(['student_code' => '00123']);

        $student->refresh();

        $this->assertSame('00123', $student->student_code);
        $this->assertDatabaseHas('students', ['student_code' => '00123']);
    }

    public function test_student_can_have_one_enrollment_per_year(): void
    {
        $student = Student::factory()->create();
        $classGroup = ClassGroup::factory()->create();

        StudentEnrollment::factory()->create([
            'student_id' => $student->id,
            'academic_year_id' => $classGroup->academic_year_id,
            'class_group_id' => $classGroup->id,
            'student_number' => 1,
        ]);

        $this->expectException(QueryException::class);

        StudentEnrollment::factory()->create([
            'student_id' => $student->id,
            'academic_year_id' => $classGroup->academic_year_id,
            'class_group_id' => $classGroup->id,
            'student_number' => 2,
        ]);
    }

    public function test_student_can_have_enrollments_across_multiple_years(): void
    {
        $student = Student::factory()->create();
        $classGroupYear1 = ClassGroup::factory()->create();
        $classGroupYear2 = ClassGroup::factory()->create();

        StudentEnrollment::factory()->create([
            'student_id' => $student->id,
            'academic_year_id' => $classGroupYear1->academic_year_id,
            'class_group_id' => $classGroupYear1->id,
            'student_number' => 1,
        ]);

        StudentEnrollment::factory()->create([
            'student_id' => $student->id,
            'academic_year_id' => $classGroupYear2->academic_year_id,
            'class_group_id' => $classGroupYear2->id,
            'student_number' => 1,
        ]);

        $this->assertCount(2, $student->enrollments()->get());
    }

    public function test_class_group_must_belong_to_same_academic_year_as_enrollment(): void
    {
        $student = Student::factory()->create();
        $year1 = AcademicYear::factory()->create();
        $year2 = AcademicYear::factory()->create();
        $classGroup = ClassGroup::factory()->create(['academic_year_id' => $year1->id]);

        $this->expectException(\InvalidArgumentException::class);

        StudentEnrollment::factory()->create([
            'student_id' => $student->id,
            'academic_year_id' => $year2->id,
            'class_group_id' => $classGroup->id,
        ]);
    }

    public function test_enrollment_snapshot_does_not_change_when_master_name_changes(): void
    {
        $student = Student::factory()->create([
            'first_name' => 'สมชาย',
            'last_name' => 'ใจดี',
        ]);
        $classGroup = ClassGroup::factory()->create();

        $enrollment = StudentEnrollment::factory()->create([
            'student_id' => $student->id,
            'academic_year_id' => $classGroup->academic_year_id,
            'class_group_id' => $classGroup->id,
            'first_name_snapshot' => 'สมชาย',
            'last_name_snapshot' => 'ใจดี',
        ]);

        $student->update(['first_name' => 'สมศักดิ์', 'last_name' => 'มั่งมี']);

        $enrollment->refresh();

        $this->assertSame('สมชาย', $enrollment->first_name_snapshot);
        $this->assertSame('ใจดี', $enrollment->last_name_snapshot);
    }

    public function test_gender_snapshot_does_not_change_when_master_gender_changes(): void
    {
        $student = Student::factory()->create(['gender' => Student::GENDER_MALE]);
        $classGroup = ClassGroup::factory()->create();
        $enrollment = StudentEnrollment::factory()->create([
            'student_id' => $student->id,
            'academic_year_id' => $classGroup->academic_year_id,
            'class_group_id' => $classGroup->id,
            'gender_snapshot' => Student::GENDER_MALE,
        ]);

        $student->update(['gender' => Student::GENDER_FEMALE]);

        $this->assertSame(Student::GENDER_MALE, $enrollment->refresh()->gender_snapshot);
    }

    public function test_gender_can_be_inferred_from_clear_thai_prefixes_without_guessing_unknown_prefixes(): void
    {
        $this->assertSame(Student::GENDER_MALE, Student::genderFromPrefix('ด.ช.'));
        $this->assertSame(Student::GENDER_FEMALE, Student::genderFromPrefix('นางสาว'));
        $this->assertSame(Student::GENDER_UNSPECIFIED, Student::genderFromPrefix('คุณ'));
    }

    public function test_unique_student_number_within_class_and_year(): void
    {
        $classGroup = ClassGroup::factory()->create();

        StudentEnrollment::factory()->create([
            'academic_year_id' => $classGroup->academic_year_id,
            'class_group_id' => $classGroup->id,
            'student_number' => 5,
        ]);

        $this->expectException(QueryException::class);

        StudentEnrollment::factory()->create([
            'academic_year_id' => $classGroup->academic_year_id,
            'class_group_id' => $classGroup->id,
            'student_number' => 5,
        ]);
    }

    public function test_null_student_number_is_rejected(): void
    {
        $classGroup = ClassGroup::factory()->create();

        $this->expectException(\InvalidArgumentException::class);

        StudentEnrollment::factory()->create([
            'academic_year_id' => $classGroup->academic_year_id,
            'class_group_id' => $classGroup->id,
            'student_number' => null,
        ]);
    }

    public function test_scope_by_code(): void
    {
        Student::factory()->create(['student_code' => '11111']);
        Student::factory()->create(['student_code' => '22222']);

        $result = Student::byCode('11111')->get();

        $this->assertCount(1, $result);
        $this->assertEquals('11111', $result->first()->student_code);
    }

    public function test_scope_search_name(): void
    {
        Student::factory()->create(['first_name' => 'วิชัย', 'last_name' => 'สุขใจ']);
        Student::factory()->create(['first_name' => 'มานี', 'last_name' => 'มีนา']);

        $result = Student::searchName('วิชัย')->get();

        $this->assertCount(1, $result);
    }

    public function test_scope_active_students(): void
    {
        Student::factory()->create(['status' => Student::STATUS_ACTIVE]);
        Student::factory()->graduated()->create();

        $this->assertEquals(1, Student::active()->count());
    }

    public function test_scope_enrolled_for_enrollment(): void
    {
        $classGroup = ClassGroup::factory()->create();

        StudentEnrollment::factory()->create([
            'academic_year_id' => $classGroup->academic_year_id,
            'class_group_id' => $classGroup->id,
            'status' => StudentEnrollment::STATUS_ENROLLED,
        ]);
        StudentEnrollment::factory()->create([
            'academic_year_id' => $classGroup->academic_year_id,
            'class_group_id' => $classGroup->id,
            'status' => StudentEnrollment::STATUS_WITHDRAWN,
        ]);

        $this->assertEquals(1, StudentEnrollment::forClassGroup($classGroup->id)->enrolled()->count());
    }
}
