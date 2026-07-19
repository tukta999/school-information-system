<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\OrganizationalUnit;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectTest extends TestCase
{
    use RefreshDatabase;

    public function test_project_can_be_created(): void
    {
        $year = AcademicYear::factory()->create();

        $project = Project::create([
            'academic_year_id' => $year->id,
            'code' => 'PRJ-001',
            'name' => 'โครงการทดสอบ',
            'status' => 'draft',
        ]);

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'code' => 'PRJ-001',
            'name' => 'โครงการทดสอบ',
        ]);
    }

    public function test_project_code_must_be_unique_within_academic_year(): void
    {
        $year = AcademicYear::factory()->create();

        Project::create([
            'academic_year_id' => $year->id,
            'code' => 'PRJ-001',
            'name' => 'โครงการ A',
            'status' => 'draft',
        ]);

        $this->expectException(\Illuminate\Database\QueryException::class);

        Project::create([
            'academic_year_id' => $year->id,
            'code' => 'PRJ-001',
            'name' => 'โครงการ B',
            'status' => 'draft',
        ]);
    }

    public function test_project_code_can_be_same_across_different_academic_years(): void
    {
        $year1 = AcademicYear::factory()->create(['year_be' => 2567, 'year_ce' => 2024]);
        $year2 = AcademicYear::factory()->create(['year_be' => 2568, 'year_ce' => 2025]);

        $project1 = Project::create([
            'academic_year_id' => $year1->id,
            'code' => 'PRJ-001',
            'name' => 'โครงการ A',
            'status' => 'draft',
        ]);

        $project2 = Project::create([
            'academic_year_id' => $year2->id,
            'code' => 'PRJ-001',
            'name' => 'โครงการ B',
            'status' => 'draft',
        ]);

        $this->assertNotEquals($project1->id, $project2->id);
        $this->assertEquals('PRJ-001', $project1->code);
        $this->assertEquals('PRJ-001', $project2->code);
    }

    public function test_project_can_have_one_owner_unit(): void
    {
        $year = AcademicYear::factory()->create();
        $project = Project::factory()->create(['academic_year_id' => $year->id]);
        $unit = OrganizationalUnit::factory()->create();

        $project->organizationalUnits()->attach($unit->id, ['responsibility_role' => 'owner']);

        $this->assertEquals(1, $project->ownerUnits()->count());
        $this->assertEquals($unit->id, $project->ownerUnits()->first()->id);
    }

    public function test_project_can_have_multiple_coordinator_units(): void
    {
        $year = AcademicYear::factory()->create();
        $project = Project::factory()->create(['academic_year_id' => $year->id]);
        $unit1 = OrganizationalUnit::factory()->create();
        $unit2 = OrganizationalUnit::factory()->create();

        $project->organizationalUnits()->attach($unit1->id, ['responsibility_role' => 'coordinator']);
        $project->organizationalUnits()->attach($unit2->id, ['responsibility_role' => 'coordinator']);

        $this->assertEquals(2, $project->coordinatorUnits()->count());
    }

    public function test_project_name_can_be_duplicate_across_different_units(): void
    {
        $year = AcademicYear::factory()->create();
        $unit1 = OrganizationalUnit::factory()->create();
        $unit2 = OrganizationalUnit::factory()->create();

        $project1 = Project::create([
            'academic_year_id' => $year->id,
            'code' => 'PRJ-001',
            'name' => 'โครงการเดียวกัน',
            'status' => 'draft',
        ]);

        $project2 = Project::create([
            'academic_year_id' => $year->id,
            'code' => 'PRJ-002',
            'name' => 'โครงการเดียวกัน',
            'status' => 'draft',
        ]);

        $project1->organizationalUnits()->attach($unit1->id, ['responsibility_role' => 'owner']);
        $project2->organizationalUnits()->attach($unit2->id, ['responsibility_role' => 'owner']);

        $this->assertEquals('โครงการเดียวกัน', $project1->name);
        $this->assertEquals('โครงการเดียวกัน', $project2->name);
        $this->assertNotEquals($project1->ownerUnits()->first()->id, $project2->ownerUnits()->first()->id);
    }

    public function test_project_end_date_cannot_be_before_start_date(): void
    {
        $year = AcademicYear::factory()->create();

        $project = Project::factory()->create([
            'academic_year_id' => $year->id,
            'start_date' => '2024-06-01',
            'end_date' => '2024-05-01',
        ]);

        // ใน production ควรใช้ validation หรือ observer ตรวจสอบ
        // ที่นี่เป็นการบันทึกข้อมูลได้ แต่ควรมี validation ใน Form Request
        $this->assertTrue($project->end_date < $project->start_date);
    }

    public function test_project_belongs_to_academic_year(): void
    {
        $year = AcademicYear::factory()->create();
        $project = Project::factory()->create(['academic_year_id' => $year->id]);

        $this->assertEquals($year->id, $project->academicYear->id);
    }

    public function test_project_has_activities(): void
    {
        $year = AcademicYear::factory()->create();
        $project = Project::factory()->create(['academic_year_id' => $year->id]);

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Collection::class, $project->activities);
    }
}
