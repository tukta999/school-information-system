<?php

namespace Tests\Feature;

use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\ClassGroup;
use App\Models\Personnel;
use App\Models\Subject;
use App\Models\TeachingAssignment;
use App\Models\TeachingLoad;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TeachingLoadTest extends TestCase
{
    use RefreshDatabase;

    private function makeTermAndClassGroup(): array
    {
        $year = AcademicYear::factory()->create();
        $term = AcademicTerm::factory()->create(['academic_year_id' => $year->id]);
        $classGroup = ClassGroup::factory()->create(['academic_year_id' => $year->id]);

        return [$year, $term, $classGroup];
    }

    public function test_new_teaching_load_has_draft_status_before_save(): void
    {
        $teachingLoad = new TeachingLoad();

        $this->assertEquals(TeachingLoad::STATUS_DRAFT, $teachingLoad->status);
    }

    public function test_created_teaching_load_without_explicit_status_is_draft(): void
    {
        [, $term] = $this->makeTermAndClassGroup();
        $personnel = Personnel::factory()->create();

        $teachingLoad = TeachingLoad::create([
            'personnel_id' => $personnel->id,
            'academic_term_id' => $term->id,
        ]);

        $this->assertEquals(TeachingLoad::STATUS_DRAFT, $teachingLoad->status);
        $this->assertEquals(TeachingLoad::STATUS_DRAFT, $teachingLoad->fresh()->status);
    }

    public function test_one_teaching_load_per_personnel_per_term(): void
    {
        [$year, $term, $classGroup] = $this->makeTermAndClassGroup();
        $personnel = Personnel::factory()->create();

        TeachingLoad::create([
            'personnel_id' => $personnel->id,
            'academic_term_id' => $term->id,
        ]);

        $this->expectException(QueryException::class);

        TeachingLoad::create([
            'personnel_id' => $personnel->id,
            'academic_term_id' => $term->id,
        ]);
    }

    public function test_teaching_assignments_table_has_no_personnel_or_instructor_role_column(): void
    {
        $columns = Schema::getColumnListing('teaching_assignments');

        $this->assertNotContains('personnel_id', $columns);
        $this->assertNotContains('instructor_role', $columns);
    }

    public function test_class_group_must_belong_to_same_year_as_teaching_load_term(): void
    {
        [$year1, $term1] = $this->makeTermAndClassGroup();
        $year2 = AcademicYear::factory()->create();
        $otherClassGroup = ClassGroup::factory()->create(['academic_year_id' => $year2->id]);

        $personnel = Personnel::factory()->create();
        $teachingLoad = TeachingLoad::create([
            'personnel_id' => $personnel->id,
            'academic_term_id' => $term1->id,
        ]);

        $this->expectException(\InvalidArgumentException::class);

        TeachingAssignment::create([
            'teaching_load_id' => $teachingLoad->id,
            'subject_code' => 'MATH101',
            'subject_name' => 'คณิตศาสตร์',
            'class_group_id' => $otherClassGroup->id,
            'periods_per_week' => 3,
            'minutes_per_period' => 50,
        ]);
    }

    public function test_subject_snapshot_does_not_change_when_subject_master_is_updated(): void
    {
        [, $term, $classGroup] = $this->makeTermAndClassGroup();
        $subject = Subject::factory()->create(['code' => 'MATH101', 'name_th' => 'คณิตศาสตร์เดิม']);
        $personnel = Personnel::factory()->create();

        $teachingLoad = TeachingLoad::create([
            'personnel_id' => $personnel->id,
            'academic_term_id' => $term->id,
        ]);

        $assignment = TeachingAssignment::create([
            'teaching_load_id' => $teachingLoad->id,
            'subject_id' => $subject->id,
            'subject_code' => $subject->code,
            'subject_name' => $subject->name_th,
            'class_group_id' => $classGroup->id,
            'periods_per_week' => 3,
            'minutes_per_period' => 50,
        ]);

        $subject->update(['name_th' => 'คณิตศาสตร์ใหม่']);
        $assignment->refresh();

        $this->assertEquals('คณิตศาสตร์เดิม', $assignment->subject_name);
    }

    public function test_duplicate_subject_and_class_group_in_same_load_is_rejected(): void
    {
        [, $term, $classGroup] = $this->makeTermAndClassGroup();
        $personnel = Personnel::factory()->create();

        $teachingLoad = TeachingLoad::create([
            'personnel_id' => $personnel->id,
            'academic_term_id' => $term->id,
        ]);

        TeachingAssignment::create([
            'teaching_load_id' => $teachingLoad->id,
            'subject_code' => 'MATH101',
            'subject_name' => 'คณิตศาสตร์',
            'class_group_id' => $classGroup->id,
            'periods_per_week' => 3,
            'minutes_per_period' => 50,
        ]);

        $this->expectException(QueryException::class);

        TeachingAssignment::create([
            'teaching_load_id' => $teachingLoad->id,
            'subject_code' => 'MATH101',
            'subject_name' => 'คณิตศาสตร์',
            'class_group_id' => $classGroup->id,
            'periods_per_week' => 2,
            'minutes_per_period' => 50,
        ]);
    }

    public function test_3_periods_of_50_minutes_calculates_to_2_hours_30_minutes(): void
    {
        [, $term, $classGroup] = $this->makeTermAndClassGroup();
        $personnel = Personnel::factory()->create();
        $teachingLoad = TeachingLoad::create([
            'personnel_id' => $personnel->id,
            'academic_term_id' => $term->id,
        ]);

        $assignment = TeachingAssignment::create([
            'teaching_load_id' => $teachingLoad->id,
            'subject_code' => 'MATH101',
            'subject_name' => 'คณิตศาสตร์',
            'class_group_id' => $classGroup->id,
            'periods_per_week' => 3,
            'minutes_per_period' => 50,
        ]);

        $this->assertEquals(150, $assignment->totalMinutesPerWeek());
        $this->assertEquals(['hours' => 2, 'minutes' => 30], $assignment->totalHoursAndMinutes());
        $this->assertEquals(2.50, $assignment->totalHoursDecimal());
    }

    public function test_20_periods_of_50_minutes_calculates_to_16_hours_40_minutes(): void
    {
        [, $term, $classGroup] = $this->makeTermAndClassGroup();
        $personnel = Personnel::factory()->create();
        $teachingLoad = TeachingLoad::create([
            'personnel_id' => $personnel->id,
            'academic_term_id' => $term->id,
        ]);

        $assignment = TeachingAssignment::create([
            'teaching_load_id' => $teachingLoad->id,
            'subject_code' => 'MATH101',
            'subject_name' => 'คณิตศาสตร์',
            'class_group_id' => $classGroup->id,
            'periods_per_week' => 20,
            'minutes_per_period' => 50,
        ]);

        $this->assertEquals(1000, $assignment->totalMinutesPerWeek());
        $this->assertEquals(['hours' => 16, 'minutes' => 40], $assignment->totalHoursAndMinutes());
        $this->assertEquals(16.67, $assignment->totalHoursDecimal());
    }

    public function test_periods_per_week_must_be_greater_than_zero(): void
    {
        [, $term, $classGroup] = $this->makeTermAndClassGroup();
        $personnel = Personnel::factory()->create();
        $teachingLoad = TeachingLoad::create([
            'personnel_id' => $personnel->id,
            'academic_term_id' => $term->id,
        ]);

        $this->expectException(\InvalidArgumentException::class);

        TeachingAssignment::create([
            'teaching_load_id' => $teachingLoad->id,
            'subject_code' => 'MATH101',
            'subject_name' => 'คณิตศาสตร์',
            'class_group_id' => $classGroup->id,
            'periods_per_week' => 0,
            'minutes_per_period' => 50,
        ]);
    }

    public function test_minutes_per_period_must_be_greater_than_zero(): void
    {
        [, $term, $classGroup] = $this->makeTermAndClassGroup();
        $personnel = Personnel::factory()->create();
        $teachingLoad = TeachingLoad::create([
            'personnel_id' => $personnel->id,
            'academic_term_id' => $term->id,
        ]);

        $this->expectException(\InvalidArgumentException::class);

        TeachingAssignment::create([
            'teaching_load_id' => $teachingLoad->id,
            'subject_code' => 'MATH101',
            'subject_name' => 'คณิตศาสตร์',
            'class_group_id' => $classGroup->id,
            'periods_per_week' => 3,
            'minutes_per_period' => 0,
        ]);
    }

    public function test_total_for_whole_load_sums_minutes_before_converting_to_hours(): void
    {
        [, $term, $classGroup] = $this->makeTermAndClassGroup();
        $classGroup2 = ClassGroup::factory()->create(['academic_year_id' => $term->academic_year_id]);
        $personnel = Personnel::factory()->create();
        $teachingLoad = TeachingLoad::create([
            'personnel_id' => $personnel->id,
            'academic_term_id' => $term->id,
        ]);

        // 3x50 = 150 minutes (2.50h) and 20x50 = 1000 minutes (16.67h rounded individually)
        // but combined minutes = 1150 -> 19h10m, decimal 19.17
        // this must NOT equal 2.50 + 16.67 = 19.17 by coincidence check via raw minutes path
        TeachingAssignment::create([
            'teaching_load_id' => $teachingLoad->id,
            'subject_code' => 'MATH101',
            'subject_name' => 'คณิตศาสตร์',
            'class_group_id' => $classGroup->id,
            'periods_per_week' => 3,
            'minutes_per_period' => 50,
        ]);

        TeachingAssignment::create([
            'teaching_load_id' => $teachingLoad->id,
            'subject_code' => 'SCI101',
            'subject_name' => 'วิทยาศาสตร์',
            'class_group_id' => $classGroup2->id,
            'periods_per_week' => 20,
            'minutes_per_period' => 50,
        ]);

        $teachingLoad->load('teachingAssignments');

        $this->assertEquals(1150, $teachingLoad->totalMinutesPerWeek());
        $this->assertEquals(['hours' => 19, 'minutes' => 10], $teachingLoad->totalHoursAndMinutes());
        $this->assertEquals(19.17, $teachingLoad->totalHoursDecimal());
    }
}
