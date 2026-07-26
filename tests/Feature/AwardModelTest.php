<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Award;
use App\Models\AwardPersonnel;
use App\Models\AwardStudentRecipient;
use App\Models\ClassGroup;
use App\Models\Personnel;
use App\Models\StudentEnrollment;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class AwardModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_award_relationships_load(): void
    {
        $award = Award::factory()->student()->create();
        $classGroup = ClassGroup::factory()->create(['academic_year_id' => $award->academic_year_id]);
        $enrollment = StudentEnrollment::factory()->withClassGroupInYear($classGroup)->create();
        AwardStudentRecipient::factory()->create([
            'award_id' => $award->id,
            'student_enrollment_id' => $enrollment->id,
        ]);
        $personnel = Personnel::factory()->create();
        $award->personnel()->attach($personnel->id, ['duty_role' => 'ครูผู้ฝึกสอน']);

        $award->refresh();

        $this->assertCount(1, $award->studentRecipients);
        $this->assertCount(1, $award->personnel);
        $this->assertEquals('ครูผู้ฝึกสอน', $award->personnel->first()->pivot->duty_role);
    }

    public function test_student_recipient_snapshot_matches_enrollment(): void
    {
        $classGroup = ClassGroup::factory()->create();
        $enrollment = StudentEnrollment::factory()->create([
            'academic_year_id' => $classGroup->academic_year_id,
            'class_group_id' => $classGroup->id,
        ]);
        $award = Award::factory()->student()->create(['academic_year_id' => $enrollment->academic_year_id]);

        $recipient = AwardStudentRecipient::create([
            'award_id' => $award->id,
            'student_enrollment_id' => $enrollment->id,
            'student_code' => $enrollment->student->student_code,
            'prefix' => $enrollment->prefix_snapshot,
            'first_name' => $enrollment->first_name_snapshot,
            'last_name' => $enrollment->last_name_snapshot,
            'class_code' => $enrollment->classGroup->class_code,
            'student_number' => $enrollment->student_number,
        ]);

        $this->assertEquals($enrollment->student->student_code, $recipient->student_code);
        $this->assertEquals($enrollment->classGroup->class_code, $recipient->class_code);
    }

    public function test_recipient_rejects_mismatched_academic_year(): void
    {
        $award = Award::factory()->student()->create();
        $otherYear = AcademicYear::factory()->create();
        $otherClassGroup = ClassGroup::factory()->create(['academic_year_id' => $otherYear->id]);
        $enrollment = StudentEnrollment::factory()->withClassGroupInYear($otherClassGroup)->create();

        $this->expectException(InvalidArgumentException::class);

        AwardStudentRecipient::create([
            'award_id' => $award->id,
            'student_enrollment_id' => $enrollment->id,
            'student_code' => $enrollment->student->student_code,
            'prefix' => $enrollment->prefix_snapshot,
            'first_name' => $enrollment->first_name_snapshot,
            'last_name' => $enrollment->last_name_snapshot,
            'class_code' => $enrollment->classGroup->class_code,
            'student_number' => $enrollment->student_number,
        ]);
    }

    public function test_duplicate_student_recipient_on_same_award_is_rejected(): void
    {
        $award = Award::factory()->student()->create();
        $classGroup = ClassGroup::factory()->create(['academic_year_id' => $award->academic_year_id]);
        $enrollment = StudentEnrollment::factory()->withClassGroupInYear($classGroup)->create();

        AwardStudentRecipient::factory()->create([
            'award_id' => $award->id,
            'student_enrollment_id' => $enrollment->id,
        ]);

        $this->expectException(QueryException::class);

        AwardStudentRecipient::create([
            'award_id' => $award->id,
            'student_enrollment_id' => $enrollment->id,
            'student_code' => $enrollment->student->student_code,
            'prefix' => $enrollment->prefix_snapshot,
            'first_name' => $enrollment->first_name_snapshot,
            'last_name' => $enrollment->last_name_snapshot,
            'class_code' => $enrollment->classGroup->class_code,
            'student_number' => $enrollment->student_number,
        ]);
    }

    public function test_duplicate_personnel_on_same_award_is_rejected(): void
    {
        $award = Award::factory()->student()->create();
        $personnel = Personnel::factory()->create();

        AwardPersonnel::create([
            'award_id' => $award->id,
            'personnel_id' => $personnel->id,
        ]);

        $this->expectException(QueryException::class);

        AwardPersonnel::create([
            'award_id' => $award->id,
            'personnel_id' => $personnel->id,
        ]);
    }

    public function test_student_award_cannot_use_school_workflow_status(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Award::factory()->student()->create(['status' => Award::STATUS_DRAFT]);
    }

    public function test_school_award_cannot_use_published_status(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Award::factory()->school()->create(['status' => Award::STATUS_PUBLISHED]);
    }

    public function test_school_award_requires_school_name_snapshot(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Award::factory()->school()->create(['school_name_snapshot' => null]);
    }

    public function test_award_level_other_requires_award_level_other_value(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Award::factory()->student()->create([
            'award_level' => Award::LEVEL_OTHER,
            'award_level_other' => null,
        ]);
    }

    public function test_other_award_level_is_supported(): void
    {
        $otherAward = Award::factory()->school()->create([
            'award_level' => Award::LEVEL_OTHER,
            'award_level_other' => 'ระดับสหวิทยาเขต',
        ]);

        $this->assertSame('ระดับสหวิทยาเขต', $otherAward->award_level_label);
    }

    public function test_network_award_level_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Award::factory()->student()->create(['award_level' => 'network']);
    }

    public function test_invalid_award_level_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Award::factory()->student()->create(['award_level' => 'not-a-real-level']);
    }
}
