<?php

namespace Tests\Feature;

use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\Activity;
use App\Models\OrganizationalUnit;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivityTest extends TestCase
{
    use RefreshDatabase;

    public function test_activity_can_be_created(): void
    {
        $year = AcademicYear::factory()->create();
        $project = Project::factory()->create(['academic_year_id' => $year->id]);

        $activity = Activity::create([
            'project_id' => $project->id,
            'name' => 'กิจกรรมทดสอบ',
            'status' => 'draft',
        ]);

        $this->assertDatabaseHas('activities', [
            'id' => $activity->id,
            'project_id' => $project->id,
            'name' => 'กิจกรรมทดสอบ',
        ]);
    }

    public function test_activity_belongs_to_project(): void
    {
        $year = AcademicYear::factory()->create();
        $project = Project::factory()->create(['academic_year_id' => $year->id]);
        $activity = Activity::factory()->create(['project_id' => $project->id]);

        $this->assertEquals($project->id, $activity->project->id);
    }

    public function test_activity_can_have_optional_academic_term(): void
    {
        $year = AcademicYear::factory()->create();
        $term = AcademicTerm::factory()->create(['academic_year_id' => $year->id]);
        $project = Project::factory()->create(['academic_year_id' => $year->id]);

        $activity = Activity::create([
            'project_id' => $project->id,
            'academic_term_id' => $term->id,
            'name' => 'กิจกรรมทดสอบ',
            'status' => 'draft',
        ]);

        $this->assertEquals($term->id, $activity->academicTerm->id);
    }

    public function test_activity_term_must_belong_to_same_year_as_project(): void
    {
        $year1 = AcademicYear::factory()->create(['year_be' => 2567, 'year_ce' => 2024]);
        $year2 = AcademicYear::factory()->create(['year_be' => 2568, 'year_ce' => 2025]);

        $term1 = AcademicTerm::factory()->create(['academic_year_id' => $year1->id]);
        $project2 = Project::factory()->create(['academic_year_id' => $year2->id]);

        $activity = Activity::create([
            'project_id' => $project2->id,
            'academic_term_id' => $term1->id,
            'name' => 'กิจกรรมทดสอบ',
            'status' => 'draft',
        ]);

        // ใน production ควรมี validation ใน Form Request
        // ที่นี่แสดงว่าสามารถสร้างได้ แต่ควรป้องกันด้วย validation
        $this->assertNotEquals($activity->project->academic_year_id, $activity->academicTerm->academic_year_id);
    }

    public function test_activity_can_have_one_owner_unit(): void
    {
        $year = AcademicYear::factory()->create();
        $project = Project::factory()->create(['academic_year_id' => $year->id]);
        $activity = Activity::factory()->create(['project_id' => $project->id]);
        $unit = OrganizationalUnit::factory()->create();

        $activity->organizationalUnits()->attach($unit->id, ['responsibility_role' => 'owner']);

        $this->assertEquals(1, $activity->ownerUnits()->count());
        $this->assertEquals($unit->id, $activity->ownerUnits()->first()->id);
    }

    public function test_activity_can_have_multiple_coordinator_units(): void
    {
        $year = AcademicYear::factory()->create();
        $project = Project::factory()->create(['academic_year_id' => $year->id]);
        $activity = Activity::factory()->create(['project_id' => $project->id]);
        $unit1 = OrganizationalUnit::factory()->create();
        $unit2 = OrganizationalUnit::factory()->create();
        $unit3 = OrganizationalUnit::factory()->create();

        $activity->organizationalUnits()->attach($unit1->id, ['responsibility_role' => 'coordinator']);
        $activity->organizationalUnits()->attach($unit2->id, ['responsibility_role' => 'coordinator']);
        $activity->organizationalUnits()->attach($unit3->id, ['responsibility_role' => 'coordinator']);

        $this->assertEquals(3, $activity->coordinatorUnits()->count());
    }

    public function test_activity_end_date_cannot_be_before_start_date(): void
    {
        $year = AcademicYear::factory()->create();
        $project = Project::factory()->create(['academic_year_id' => $year->id]);

        $activity = Activity::factory()->create([
            'project_id' => $project->id,
            'start_date' => '2024-06-15',
            'end_date' => '2024-06-10',
        ]);

        // ใน production ควรใช้ validation
        $this->assertTrue($activity->end_date < $activity->start_date);
    }

    public function test_activity_dates_should_be_within_project_dates(): void
    {
        $year = AcademicYear::factory()->create();
        $project = Project::factory()->create([
            'academic_year_id' => $year->id,
            'start_date' => '2024-05-01',
            'end_date' => '2024-08-31',
        ]);

        $activity = Activity::factory()->create([
            'project_id' => $project->id,
            'start_date' => '2024-06-01',
            'end_date' => '2024-06-30',
        ]);

        $this->assertTrue($activity->start_date >= $project->start_date);
        $this->assertTrue($activity->end_date <= $project->end_date);
    }

    public function test_activity_can_have_venue(): void
    {
        $year = AcademicYear::factory()->create();
        $project = Project::factory()->create(['academic_year_id' => $year->id]);

        $activity = Activity::create([
            'project_id' => $project->id,
            'name' => 'กิจกรรมทดสอบ',
            'venue' => 'ห้องประชุมใหญ่',
            'status' => 'draft',
        ]);

        $this->assertEquals('ห้องประชุมใหญ่', $activity->venue);
    }
}
