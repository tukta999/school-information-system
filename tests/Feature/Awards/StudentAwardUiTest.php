<?php

namespace Tests\Feature\Awards;

use App\Models\AcademicYear;
use App\Models\Award;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentAwardUiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_index_uses_automatic_filters_and_responsive_result_layouts(): void
    {
        $staff = $this->staffUser();
        $year = AcademicYear::factory()->create();
        $award = Award::factory()->student()->create([
            'academic_year_id' => $year->id,
            'created_by' => $staff->id,
            'title' => 'รางวัลออกแบบ UI',
        ]);

        $this->actingAs($staff)
            ->get(route('awards.students.index', ['academic_year_id' => $year->id]))
            ->assertOk()
            ->assertSee('student-award-index-page', false)
            ->assertSee('student-award-filter', false)
            ->assertSee('data-form-id="studentAwardFilterForm"', false)
            ->assertSee('data-results-id="awardsTableContainer"', false)
            ->assertSee('data-change-fields="filterAcademicYear,filterOrgUnit,filterAwardLevel,filterPerPage"', false)
            ->assertSee('student-award-index-table', false)
            ->assertSee('student-award-mobile-row', false)
            ->assertSee('student-award-level-badge', false)
            ->assertSee('aria-label="ดูรายละเอียด '.$award->title.'"', false);
    }

    public function test_create_uses_sectioned_form_and_responsive_evidence_controls(): void
    {
        $staff = $this->staffUser();
        AcademicYear::factory()->create();

        $this->actingAs($staff)
            ->get(route('awards.students.create'))
            ->assertOk()
            ->assertSee('student-award-form-page', false)
            ->assertSee('student-award-form-surface', false)
            ->assertSee('student-award-picker-group', false)
            ->assertSee('student-award-form-attachment-group', false)
            ->assertSee('student-award-form-actions', false)
            ->assertSee('id="awardLevelOtherWrap"', false)
            ->assertSee('data-be-datepicker', false)
            ->assertSee('data-submit-loading', false);
    }

    public function test_show_uses_professional_detail_actions_and_evidence_surface(): void
    {
        $staff = $this->staffUser();
        $year = AcademicYear::factory()->create();
        $award = Award::factory()->student()->create([
            'academic_year_id' => $year->id,
            'created_by' => $staff->id,
            'title' => 'รางวัลหน้ารายละเอียด',
        ]);

        $this->actingAs($staff)
            ->get(route('awards.students.show', $award))
            ->assertOk()
            ->assertSee('student-award-page', false)
            ->assertSee('student-award-surface', false)
            ->assertSee('student-award-detail-grid', false)
            ->assertSee('id="studentAwardStudentsHeading"', false)
            ->assertSee('id="studentAwardPersonnelHeading"', false)
            ->assertSee('student-award-empty-state', false)
            ->assertSee('student-award-evidence-group', false)
            ->assertSee('student-award-icon-button', false)
            ->assertSee('data-confirm-modal', false);
    }

    private function staffUser(): User
    {
        $user = User::factory()->create();
        $user->assignRole('staff');

        return $user;
    }
}
