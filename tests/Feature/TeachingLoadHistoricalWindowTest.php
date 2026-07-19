<?php

namespace Tests\Feature;

use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\ClassGroup;
use App\Models\HistoricalEntryWindow;
use App\Models\OrganizationalUnit;
use App\Models\Personnel;
use App\Models\PersonnelUnitAssignment;
use App\Models\TeachingLoad;
use App\Models\User;
use App\Services\TeachingLoadService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeachingLoadHistoricalWindowTest extends TestCase
{
    use RefreshDatabase;

    protected TeachingLoadService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        $this->service = app(TeachingLoadService::class);
    }

    private function makeClosedYearSetup(): array
    {
        $year = AcademicYear::factory()->closed()->create();
        $term = AcademicTerm::factory()->create(['academic_year_id' => $year->id, 'status' => 'closed']);
        $classGroup = ClassGroup::factory()->create(['academic_year_id' => $year->id]);

        return [$year, $term, $classGroup];
    }

    private function makeOwner(): array
    {
        $user = User::factory()->create();
        $user->assignRole('staff');
        $personnel = Personnel::factory()->create(['user_id' => $user->id]);

        return [$user, $personnel];
    }

    public function test_owner_cannot_edit_after_entry_closes_at_without_window(): void
    {
        [$year, $term] = $this->makeClosedYearSetup();
        [$owner, $personnel] = $this->makeOwner();
        $this->actingAs($owner);

        $this->expectException(\InvalidArgumentException::class);

        $this->service->createDraft($owner, $personnel->id, $term->id);
    }

    public function test_owner_can_enter_during_active_window(): void
    {
        [$year, $term, $classGroup] = $this->makeClosedYearSetup();
        [$owner, $personnel] = $this->makeOwner();

        $window = HistoricalEntryWindow::factory()->create([
            'academic_year_id' => $year->id,
            'academic_term_id' => $term->id,
        ]);
        $window->modules()->create(['module' => 'teaching_assignments']);
        $window->personnel()->create(['personnel_id' => $personnel->id]);

        $this->actingAs($owner);

        $load = $this->service->createDraft($owner, $personnel->id, $term->id);

        $this->assertEquals(TeachingLoad::STATUS_DRAFT, $load->status);
    }

    public function test_owner_cannot_edit_after_entry_closes_at_even_with_expired_window(): void
    {
        [$year, $term] = $this->makeClosedYearSetup();
        [$owner, $personnel] = $this->makeOwner();

        $window = HistoricalEntryWindow::factory()->entryClosed()->create([
            'academic_year_id' => $year->id,
            'academic_term_id' => $term->id,
        ]);
        $window->modules()->create(['module' => 'teaching_assignments']);
        $window->personnel()->create(['personnel_id' => $personnel->id]);

        $this->actingAs($owner);

        $this->expectException(\InvalidArgumentException::class);

        $this->service->createDraft($owner, $personnel->id, $term->id);
    }

    public function test_reviewer_can_still_approve_during_entry_closed_but_review_open_period(): void
    {
        [$year, $term, $classGroup] = $this->makeClosedYearSetup();
        [$owner, $personnel] = $this->makeOwner();

        $window = HistoricalEntryWindow::factory()->create([
            'academic_year_id' => $year->id,
            'academic_term_id' => $term->id,
        ]);
        $window->modules()->create(['module' => 'teaching_assignments']);
        $window->personnel()->create(['personnel_id' => $personnel->id]);

        $this->actingAs($owner);
        $load = $this->service->createDraft($owner, $personnel->id, $term->id);
        $this->service->addAssignment($owner, $load, [
            'subject_code' => 'MATH101',
            'subject_name' => 'คณิตศาสตร์',
            'class_group_id' => $classGroup->id,
            'periods_per_week' => 3,
            'minutes_per_period' => 50,
        ]);
        $load = $this->service->submit($owner, $load);

        // move window into entry_closed-but-review-open state
        $window->update([
            'opens_at' => now()->subDays(10),
            'entry_closes_at' => now()->subDay(),
            'review_closes_at' => now()->addDays(7),
        ]);

        $executive = User::factory()->create();
        $executive->assignRole('executive');
        Personnel::factory()->create(['user_id' => $executive->id]);
        $this->actingAs($executive);

        $load = $this->service->approve($executive, $load->fresh());

        $this->assertEquals(TeachingLoad::STATUS_APPROVED, $load->status);
    }

    public function test_read_only_after_review_closes_at(): void
    {
        [$year, $term, $classGroup] = $this->makeClosedYearSetup();
        [$owner, $personnel] = $this->makeOwner();

        $window = HistoricalEntryWindow::factory()->completed()->create([
            'academic_year_id' => $year->id,
            'academic_term_id' => $term->id,
        ]);
        $window->modules()->create(['module' => 'teaching_assignments']);
        $window->personnel()->create(['personnel_id' => $personnel->id]);

        $this->actingAs($owner);
        $this->expectException(\InvalidArgumentException::class);

        $this->service->createDraft($owner, $personnel->id, $term->id);
    }

    private function submitPendingLoad(): array
    {
        [$year, $term, $classGroup] = $this->makeClosedYearSetup();
        [$owner, $personnel] = $this->makeOwner();

        $window = HistoricalEntryWindow::factory()->create([
            'academic_year_id' => $year->id,
            'academic_term_id' => $term->id,
        ]);
        $window->modules()->create(['module' => 'teaching_assignments']);
        $window->personnel()->create(['personnel_id' => $personnel->id]);

        $this->actingAs($owner);
        $load = $this->service->createDraft($owner, $personnel->id, $term->id);
        $this->service->addAssignment($owner, $load, [
            'subject_code' => 'MATH101',
            'subject_name' => 'คณิตศาสตร์',
            'class_group_id' => $classGroup->id,
            'periods_per_week' => 3,
            'minutes_per_period' => 50,
        ]);
        $load = $this->service->submit($owner, $load);

        return [$load, $window, $year, $term];
    }

    public function test_reviewer_without_personnel_record_can_review_during_review_period(): void
    {
        [$load, $window] = $this->submitPendingLoad();

        $window->update([
            'opens_at' => now()->subDays(10),
            'entry_closes_at' => now()->subDay(),
            'review_closes_at' => now()->addDays(7),
        ]);

        $executive = User::factory()->create();
        $executive->assignRole('executive');
        // ไม่มี Personnel record — scope ของรอบต้องไม่ใช้จำกัดผู้ review
        $this->actingAs($executive);

        $load = $this->service->approve($executive, $load->fresh());

        $this->assertEquals(TeachingLoad::STATUS_APPROVED, $load->status);
    }

    public function test_reviewer_outside_unit_scope_can_still_review(): void
    {
        [$load, $window] = $this->submitPendingLoad();

        // เปลี่ยนรอบเป็น scope units เพื่อพิสูจน์ว่า unit scope ไม่ผูกกับผู้ review
        $window->update([
            'scope_type' => HistoricalEntryWindow::SCOPE_UNITS,
            'opens_at' => now()->subDays(10),
            'entry_closes_at' => now()->subDay(),
            'review_closes_at' => now()->addDays(7),
        ]);
        $scopedUnit = OrganizationalUnit::factory()->create();
        $window->units()->create(['organizational_unit_id' => $scopedUnit->id]);

        $executive = User::factory()->create();
        $executive->assignRole('executive');
        $executivePersonnel = Personnel::factory()->create(['user_id' => $executive->id]);
        $otherUnit = OrganizationalUnit::factory()->create();
        PersonnelUnitAssignment::factory()->create([
            'personnel_id' => $executivePersonnel->id,
            'organizational_unit_id' => $otherUnit->id,
        ]);
        $this->actingAs($executive);

        $load = $this->service->approve($executive, $load->fresh());

        $this->assertEquals(TeachingLoad::STATUS_APPROVED, $load->status);
    }

    public function test_admin_with_approve_permission_can_review(): void
    {
        [$load, $window] = $this->submitPendingLoad();

        $window->update([
            'opens_at' => now()->subDays(10),
            'entry_closes_at' => now()->subDay(),
            'review_closes_at' => now()->addDays(7),
        ]);

        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $this->actingAs($admin);

        $load = $this->service->approve($admin, $load->fresh());

        $this->assertEquals(TeachingLoad::STATUS_APPROVED, $load->status);
    }

    public function test_staff_outside_scope_still_cannot_create_update_or_submit(): void
    {
        [$year, $term, $classGroup] = $this->makeClosedYearSetup();
        [$owner, $personnel] = $this->makeOwner();

        $window = HistoricalEntryWindow::factory()->scopePersonnel()->create([
            'academic_year_id' => $year->id,
            'academic_term_id' => $term->id,
        ]);
        $window->modules()->create(['module' => 'teaching_assignments']);
        // window ผูกกับบุคลากรอื่น ไม่ใช่ $personnel
        $otherPersonnel = Personnel::factory()->create();
        $window->personnel()->create(['personnel_id' => $otherPersonnel->id]);

        $this->actingAs($owner);
        $this->expectException(\InvalidArgumentException::class);

        $this->service->createDraft($owner, $personnel->id, $term->id);
    }

    public function test_reviewer_without_approve_permission_is_denied(): void
    {
        [$load, $window] = $this->submitPendingLoad();

        $window->update([
            'opens_at' => now()->subDays(10),
            'entry_closes_at' => now()->subDay(),
            'review_closes_at' => now()->addDays(7),
        ]);

        $staffReviewer = User::factory()->create();
        $staffReviewer->assignRole('staff');
        $this->actingAs($staffReviewer);

        $this->expectException(\InvalidArgumentException::class);

        $this->service->approve($staffReviewer, $load->fresh());
    }

    public function test_reviewer_after_review_closes_at_is_denied(): void
    {
        [$load, $window] = $this->submitPendingLoad();

        $window->update([
            'opens_at' => now()->subDays(20),
            'entry_closes_at' => now()->subDays(10),
            'review_closes_at' => now()->subDay(),
        ]);

        $executive = User::factory()->create();
        $executive->assignRole('executive');
        $this->actingAs($executive);

        $this->expectException(\InvalidArgumentException::class);

        $this->service->approve($executive, $load->fresh());
    }
}
