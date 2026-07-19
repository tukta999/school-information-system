<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\OfficialOrder;
use App\Models\OrganizationalUnit;
use App\Models\Personnel;
use App\Models\Project;
use App\Models\SpecialDuty;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SpecialDutyTest extends TestCase
{
    use RefreshDatabase;

    public function test_special_duties_table_only_has_allowed_fields(): void
    {
        $columns = Schema::getColumnListing('special_duties');

        $allowed = [
            'id',
            'academic_term_id',
            'name',
            'organizational_unit_id',
            'project_id',
            'activity_id',
            'official_order_id',
            'created_at',
            'updated_at',
            'deleted_at',
        ];

        foreach ($columns as $column) {
            $this->assertContains($column, $allowed, "Unexpected column '{$column}' found on special_duties.");
        }

        $forbidden = ['duty_type', 'start_date', 'end_date', 'hours', 'details', 'status'];
        foreach ($forbidden as $column) {
            $this->assertNotContains($column, $columns);
        }
    }

    public function test_special_duty_can_be_created_with_minimal_fields(): void
    {
        $year = AcademicYear::factory()->create();
        $term = AcademicTerm::factory()->create(['academic_year_id' => $year->id]);
        $unit = OrganizationalUnit::factory()->create();

        $duty = SpecialDuty::create([
            'academic_term_id' => $term->id,
            'name' => 'งานทะเบียน',
            'organizational_unit_id' => $unit->id,
        ]);

        $this->assertDatabaseHas('special_duties', ['id' => $duty->id, 'name' => 'งานทะเบียน']);
    }

    public function test_a_duty_can_have_multiple_personnel(): void
    {
        $year = AcademicYear::factory()->create();
        $term = AcademicTerm::factory()->create(['academic_year_id' => $year->id]);
        $unit = OrganizationalUnit::factory()->create();
        $duty = SpecialDuty::factory()->create(['academic_term_id' => $term->id, 'organizational_unit_id' => $unit->id]);

        $personnel1 = Personnel::factory()->create();
        $personnel2 = Personnel::factory()->create();

        $duty->assignments()->create(['personnel_id' => $personnel1->id, 'duty_role' => 'หัวหน้า']);
        $duty->assignments()->create(['personnel_id' => $personnel2->id, 'duty_role' => 'กรรมการ']);

        $this->assertEquals(2, $duty->personnel()->count());
    }

    public function test_unique_special_duty_and_personnel_pair(): void
    {
        $year = AcademicYear::factory()->create();
        $term = AcademicTerm::factory()->create(['academic_year_id' => $year->id]);
        $unit = OrganizationalUnit::factory()->create();
        $duty = SpecialDuty::factory()->create(['academic_term_id' => $term->id, 'organizational_unit_id' => $unit->id]);
        $personnel = Personnel::factory()->create();

        $duty->assignments()->create(['personnel_id' => $personnel->id]);

        $this->expectException(QueryException::class);

        $duty->assignments()->create(['personnel_id' => $personnel->id]);
    }

    public function test_project_must_belong_to_same_year_as_term(): void
    {
        $year1 = AcademicYear::factory()->create(['year_be' => 2567]);
        $year2 = AcademicYear::factory()->create(['year_be' => 2568]);
        $term = AcademicTerm::factory()->create(['academic_year_id' => $year1->id]);
        $unit = OrganizationalUnit::factory()->create();
        $project = Project::factory()->create(['academic_year_id' => $year2->id]);

        $this->expectException(\InvalidArgumentException::class);

        SpecialDuty::create([
            'academic_term_id' => $term->id,
            'name' => 'งานทะเบียน',
            'organizational_unit_id' => $unit->id,
            'project_id' => $project->id,
        ]);
    }

    public function test_activity_must_belong_to_selected_project(): void
    {
        $year = AcademicYear::factory()->create();
        $term = AcademicTerm::factory()->create(['academic_year_id' => $year->id]);
        $unit = OrganizationalUnit::factory()->create();
        $project1 = Project::factory()->create(['academic_year_id' => $year->id]);
        $project2 = Project::factory()->create(['academic_year_id' => $year->id]);
        $activity = Activity::factory()->create(['project_id' => $project2->id]);

        $this->expectException(\InvalidArgumentException::class);

        SpecialDuty::create([
            'academic_term_id' => $term->id,
            'name' => 'งานทะเบียน',
            'organizational_unit_id' => $unit->id,
            'project_id' => $project1->id,
            'activity_id' => $activity->id,
        ]);
    }

    public function test_activity_without_project_auto_fills_project_from_activity(): void
    {
        $year = AcademicYear::factory()->create();
        $term = AcademicTerm::factory()->create(['academic_year_id' => $year->id]);
        $unit = OrganizationalUnit::factory()->create();
        $project = Project::factory()->create(['academic_year_id' => $year->id]);
        $activity = Activity::factory()->create(['project_id' => $project->id]);

        $duty = SpecialDuty::create([
            'academic_term_id' => $term->id,
            'name' => 'งานทะเบียน',
            'organizational_unit_id' => $unit->id,
            'activity_id' => $activity->id,
        ]);

        $this->assertEquals($project->id, $duty->project_id);
    }

    public function test_official_order_must_belong_to_same_year_as_term(): void
    {
        $year1 = AcademicYear::factory()->create(['year_be' => 2567]);
        $year2 = AcademicYear::factory()->create(['year_be' => 2568]);
        $term = AcademicTerm::factory()->create(['academic_year_id' => $year1->id]);
        $unit = OrganizationalUnit::factory()->create();
        $order = OfficialOrder::factory()->create(['academic_year_id' => $year2->id]);

        $this->expectException(\InvalidArgumentException::class);

        SpecialDuty::create([
            'academic_term_id' => $term->id,
            'name' => 'งานทะเบียน',
            'organizational_unit_id' => $unit->id,
            'official_order_id' => $order->id,
        ]);
    }
}
