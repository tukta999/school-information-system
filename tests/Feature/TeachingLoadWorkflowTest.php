<?php

namespace Tests\Feature;

use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\ClassGroup;
use App\Models\Personnel;
use App\Models\TeachingAssignment;
use App\Models\TeachingLoad;
use App\Models\User;
use App\Services\TeachingLoadService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeachingLoadWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected TeachingLoadService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        $this->service = app(TeachingLoadService::class);
    }

    private function makeOwner(): array
    {
        $user = User::factory()->create();
        $user->assignRole('staff');
        $personnel = Personnel::factory()->create(['user_id' => $user->id]);

        return [$user, $personnel];
    }

    private function makeOpenTermSetup(): array
    {
        $year = AcademicYear::factory()->open()->create();
        $term = AcademicTerm::factory()->create(['academic_year_id' => $year->id, 'status' => 'open']);
        $classGroup = ClassGroup::factory()->create(['academic_year_id' => $year->id]);

        return [$year, $term, $classGroup];
    }

    private function actingAsExecutive(): User
    {
        $user = User::factory()->create();
        $user->assignRole('executive');
        $this->actingAs($user);

        return $user;
    }

    private function actingAsAdmin(): User
    {
        $user = User::factory()->create();
        $user->assignRole('admin');
        $this->actingAs($user);

        return $user;
    }

    public function test_owner_can_create_draft_and_add_assignment(): void
    {
        [$owner, $personnel] = $this->makeOwner();
        [, $term, $classGroup] = $this->makeOpenTermSetup();
        $this->actingAs($owner);

        $load = $this->service->createDraft($owner, $personnel->id, $term->id);

        $this->assertEquals(TeachingLoad::STATUS_DRAFT, $load->status);

        $assignment = $this->service->addAssignment($owner, $load, [
            'subject_code' => 'MATH101',
            'subject_name' => 'คณิตศาสตร์',
            'class_group_id' => $classGroup->id,
            'periods_per_week' => 3,
            'minutes_per_period' => 50,
        ]);

        $this->assertInstanceOf(TeachingAssignment::class, $assignment);
    }

    public function test_owner_cannot_manage_other_personnel_load(): void
    {
        [$owner] = $this->makeOwner();
        [, $otherPersonnel] = $this->makeOwner();
        [, $term] = $this->makeOpenTermSetup();
        $this->actingAs($owner);

        $this->expectException(\InvalidArgumentException::class);

        $this->service->createDraft($owner, $otherPersonnel->id, $term->id);
    }

    public function test_submit_fails_without_any_assignment(): void
    {
        [$owner, $personnel] = $this->makeOwner();
        [, $term] = $this->makeOpenTermSetup();
        $this->actingAs($owner);

        $load = $this->service->createDraft($owner, $personnel->id, $term->id);

        $this->expectException(\InvalidArgumentException::class);

        $this->service->submit($owner, $load);
    }

    public function test_submit_moves_draft_to_pending(): void
    {
        [$owner, $personnel] = $this->makeOwner();
        [, $term, $classGroup] = $this->makeOpenTermSetup();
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

        $this->assertEquals(TeachingLoad::STATUS_PENDING, $load->status);
        $this->assertNotNull($load->submitted_at);
        $this->assertEquals($owner->id, $load->submitted_by);
    }

    public function test_owner_cannot_edit_pending_load(): void
    {
        [$owner, $personnel] = $this->makeOwner();
        [, $term, $classGroup] = $this->makeOpenTermSetup();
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

        $this->expectException(\InvalidArgumentException::class);

        $this->service->addAssignment($owner, $load, [
            'subject_code' => 'SCI101',
            'subject_name' => 'วิทยาศาสตร์',
            'class_group_id' => $classGroup->id,
            'periods_per_week' => 2,
            'minutes_per_period' => 50,
        ]);
    }

    public function test_executive_can_approve_pending_load(): void
    {
        [$owner, $personnel] = $this->makeOwner();
        [, $term, $classGroup] = $this->makeOpenTermSetup();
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

        $executive = $this->actingAsExecutive();
        $load = $this->service->approve($executive, $load);

        $this->assertEquals(TeachingLoad::STATUS_APPROVED, $load->status);
        $this->assertEquals($executive->id, $load->reviewed_by);
    }

    public function test_approved_load_is_read_only(): void
    {
        [$owner, $personnel] = $this->makeOwner();
        [, $term, $classGroup] = $this->makeOpenTermSetup();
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

        $executive = $this->actingAsExecutive();
        $load = $this->service->approve($executive, $load);

        $this->actingAs($owner);
        $this->expectException(\InvalidArgumentException::class);

        $this->service->addAssignment($owner, $load, [
            'subject_code' => 'SCI101',
            'subject_name' => 'วิทยาศาสตร์',
            'class_group_id' => $classGroup->id,
            'periods_per_week' => 2,
            'minutes_per_period' => 50,
        ]);
    }

    public function test_reject_requires_reason(): void
    {
        [$owner, $personnel] = $this->makeOwner();
        [, $term, $classGroup] = $this->makeOpenTermSetup();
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

        $executive = $this->actingAsExecutive();

        $this->expectException(\InvalidArgumentException::class);

        $this->service->reject($executive, $load, '');
    }

    public function test_rejected_load_can_be_edited_and_resubmitted_by_owner(): void
    {
        [$owner, $personnel] = $this->makeOwner();
        [, $term, $classGroup] = $this->makeOpenTermSetup();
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

        $executive = $this->actingAsExecutive();
        $load = $this->service->reject($executive, $load, 'ข้อมูลไม่ถูกต้อง');

        $this->assertEquals(TeachingLoad::STATUS_REJECTED, $load->status);
        $this->assertEquals('ข้อมูลไม่ถูกต้อง', $load->rejection_reason);

        $this->actingAs($owner);
        $this->service->addAssignment($owner, $load, [
            'subject_code' => 'SCI101',
            'subject_name' => 'วิทยาศาสตร์',
            'class_group_id' => $classGroup->id,
            'periods_per_week' => 2,
            'minutes_per_period' => 50,
        ]);

        $load = $this->service->submit($owner, $load);
        $this->assertEquals(TeachingLoad::STATUS_PENDING, $load->status);
        $this->assertNull($load->rejection_reason);
    }

    public function test_admin_can_manage_any_teaching_load(): void
    {
        [$owner, $personnel] = $this->makeOwner();
        [, $term, $classGroup] = $this->makeOpenTermSetup();

        $admin = $this->actingAsAdmin();
        $load = $this->service->createDraft($admin, $personnel->id, $term->id);
        $assignment = $this->service->addAssignment($admin, $load, [
            'subject_code' => 'MATH101',
            'subject_name' => 'คณิตศาสตร์',
            'class_group_id' => $classGroup->id,
            'periods_per_week' => 3,
            'minutes_per_period' => 50,
        ]);

        $this->assertInstanceOf(TeachingAssignment::class, $assignment);
        $this->assertEquals($personnel->id, $load->personnel_id);
    }

    public function test_executive_cannot_edit_teaching_assignments(): void
    {
        [$owner, $personnel] = $this->makeOwner();
        [, $term, $classGroup] = $this->makeOpenTermSetup();
        $this->actingAs($owner);

        $load = $this->service->createDraft($owner, $personnel->id, $term->id);

        $executive = $this->actingAsExecutive();

        $this->expectException(\InvalidArgumentException::class);

        $this->service->addAssignment($executive, $load, [
            'subject_code' => 'MATH101',
            'subject_name' => 'คณิตศาสตร์',
            'class_group_id' => $classGroup->id,
            'periods_per_week' => 3,
            'minutes_per_period' => 50,
        ]);
    }
}
