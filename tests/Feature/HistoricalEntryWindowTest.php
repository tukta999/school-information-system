<?php

namespace Tests\Feature;

use App\Events\HistoricalEntryWindowCancelled;
use App\Events\HistoricalEntryWindowOpened;
use App\Models\AcademicCalendarSetting;
use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\HistoricalEntryWindow;
use App\Models\OrganizationalUnit;
use App\Models\Personnel;
use App\Models\PersonnelUnitAssignment;
use App\Models\User;
use App\Services\AcademicCalendarService;
use App\Services\HistoricalEntryWindowService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class HistoricalEntryWindowTest extends TestCase
{
    use RefreshDatabase;

    protected HistoricalEntryWindowService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $this->service = app(HistoricalEntryWindowService::class);
    }

    private function actingAsSuperAdmin(): User
    {
        $user = User::factory()->create();
        $user->assignRole('super_admin');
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

    // --- Permission ---

    public function test_super_admin_can_open_window(): void
    {
        $this->actingAsSuperAdmin();
        $year = AcademicYear::factory()->closed()->create();

        $window = $this->service->openWindow([
            'academic_year_id' => $year->id,
            'academic_term_id' => null,
            'scope_type' => HistoricalEntryWindow::SCOPE_ALL,
            'opens_at' => now()->subHour(),
            'entry_closes_at' => now()->addDays(5),
            'review_closes_at' => now()->addDays(10),
            'reason' => 'ตรวจสอบข้อมูลย้อนหลัง',
        ], ['projects']);

        $this->assertDatabaseHas('historical_entry_windows', ['id' => $window->id]);
        $this->assertEqualsCanonicalizing(
            HistoricalEntryWindow::ALLOWED_MODULES,
            $window->modules()->pluck('module')->all(),
        );
    }

    public function test_admin_cannot_manage_windows(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->actingAsAdmin();
        $year = AcademicYear::factory()->closed()->create();

        $this->service->openWindow([
            'academic_year_id' => $year->id,
            'academic_term_id' => null,
            'scope_type' => HistoricalEntryWindow::SCOPE_ALL,
            'opens_at' => now()->subHour(),
            'entry_closes_at' => now()->addDays(5),
            'review_closes_at' => now()->addDays(10),
            'reason' => 'ตรวจสอบข้อมูลย้อนหลัง',
        ], ['projects']);
    }

    public function test_admin_still_has_attachment_override_permission(): void
    {
        $admin = $this->actingAsAdmin();

        $this->assertTrue($admin->hasPermissionTo('academic-years.attachments.override'));
        $this->assertFalse($admin->hasPermissionTo('historical-entry-windows.manage'));
    }

    public function test_staff_and_executive_do_not_have_manage_permission(): void
    {
        $staff = User::factory()->create();
        $staff->assignRole('staff');

        $executive = User::factory()->create();
        $executive->assignRole('executive');

        $this->assertFalse($staff->hasPermissionTo('historical-entry-windows.manage'));
        $this->assertFalse($executive->hasPermissionTo('historical-entry-windows.manage'));
    }

    // --- Creation rules ---

    public function test_window_can_only_be_created_for_closed_year(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->actingAsSuperAdmin();
        $year = AcademicYear::factory()->open()->create();

        $this->service->openWindow([
            'academic_year_id' => $year->id,
            'academic_term_id' => null,
            'scope_type' => HistoricalEntryWindow::SCOPE_ALL,
            'opens_at' => now()->subHour(),
            'entry_closes_at' => now()->addDays(5),
            'review_closes_at' => now()->addDays(10),
            'reason' => 'เหตุผล',
        ], ['projects']);
    }

    public function test_term_must_belong_to_same_year(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->actingAsSuperAdmin();
        $year = AcademicYear::factory()->closed()->create();
        $otherYear = AcademicYear::factory()->closed()->create();
        $term = AcademicTerm::factory()->create(['academic_year_id' => $otherYear->id]);

        $this->service->openWindow([
            'academic_year_id' => $year->id,
            'academic_term_id' => $term->id,
            'scope_type' => HistoricalEntryWindow::SCOPE_ALL,
            'opens_at' => now()->subHour(),
            'entry_closes_at' => now()->addDays(5),
            'review_closes_at' => now()->addDays(10),
            'reason' => 'เหตุผล',
        ], ['projects']);
    }

    public function test_opens_at_must_be_before_entry_closes_at(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->actingAsSuperAdmin();
        $year = AcademicYear::factory()->closed()->create();

        $this->service->openWindow([
            'academic_year_id' => $year->id,
            'academic_term_id' => null,
            'scope_type' => HistoricalEntryWindow::SCOPE_ALL,
            'opens_at' => now()->addDays(5),
            'entry_closes_at' => now()->subHour(),
            'review_closes_at' => now()->addDays(10),
            'reason' => 'เหตุผล',
        ], ['projects']);
    }

    public function test_entry_closes_at_must_not_be_after_review_closes_at(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->actingAsSuperAdmin();
        $year = AcademicYear::factory()->closed()->create();

        $this->service->openWindow([
            'academic_year_id' => $year->id,
            'academic_term_id' => null,
            'scope_type' => HistoricalEntryWindow::SCOPE_ALL,
            'opens_at' => now()->subHour(),
            'entry_closes_at' => now()->addDays(10),
            'review_closes_at' => now()->addDays(5),
            'reason' => 'เหตุผล',
        ], ['projects']);
    }

    public function test_reason_cannot_be_empty(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->actingAsSuperAdmin();
        $year = AcademicYear::factory()->closed()->create();

        $this->service->openWindow([
            'academic_year_id' => $year->id,
            'academic_term_id' => null,
            'scope_type' => HistoricalEntryWindow::SCOPE_ALL,
            'opens_at' => now()->subHour(),
            'entry_closes_at' => now()->addDays(5),
            'review_closes_at' => now()->addDays(10),
            'reason' => '',
        ], ['projects']);
    }

    public function test_overlapping_window_is_blocked_for_whole_academic_year(): void
    {
        $this->actingAsSuperAdmin();
        $year = AcademicYear::factory()->closed()->create();

        $this->service->openWindow([
            'academic_year_id' => $year->id,
            'academic_term_id' => null,
            'scope_type' => HistoricalEntryWindow::SCOPE_ALL,
            'opens_at' => now()->subHour(),
            'entry_closes_at' => now()->addDays(5),
            'review_closes_at' => now()->addDays(10),
            'reason' => 'เหตุผล',
        ], ['projects']);

        $this->expectException(\InvalidArgumentException::class);

        $this->service->openWindow([
            'academic_year_id' => $year->id,
            'academic_term_id' => null,
            'scope_type' => HistoricalEntryWindow::SCOPE_ALL,
            'opens_at' => now()->addDay(),
            'entry_closes_at' => now()->addDays(6),
            'review_closes_at' => now()->addDays(11),
            'reason' => 'รอบที่มีช่วงเวลาทับซ้อน',
        ], ['school_awards']);
    }

    public function test_unknown_module_cannot_use_global_window(): void
    {
        $year = AcademicYear::factory()->closed()->create();
        HistoricalEntryWindow::factory()->create(['academic_year_id' => $year->id]);
        $user = User::factory()->create();
        Personnel::factory()->create(['user_id' => $user->id]);

        $this->assertFalse($this->service->canEnter($user, $year, null, 'position_promotion'));
    }

    // --- Status calculation ---

    public function test_status_scheduled_before_opens_at(): void
    {
        $window = HistoricalEntryWindow::factory()->scheduled()->create();
        $this->assertEquals(HistoricalEntryWindow::STATUS_SCHEDULED, $window->status());
    }

    public function test_status_active_between_opens_and_entry_closes(): void
    {
        $window = HistoricalEntryWindow::factory()->create();
        $this->assertEquals(HistoricalEntryWindow::STATUS_ACTIVE, $window->status());
    }

    public function test_status_entry_closed_between_entry_and_review_closes(): void
    {
        $window = HistoricalEntryWindow::factory()->entryClosed()->create();
        $this->assertEquals(HistoricalEntryWindow::STATUS_ENTRY_CLOSED, $window->status());
    }

    public function test_status_completed_after_review_closes(): void
    {
        $window = HistoricalEntryWindow::factory()->completed()->create();
        $this->assertEquals(HistoricalEntryWindow::STATUS_COMPLETED, $window->status());
    }

    public function test_status_cancelled_when_cancelled_at_set(): void
    {
        $window = HistoricalEntryWindow::factory()->cancelled()->create();
        $this->assertEquals(HistoricalEntryWindow::STATUS_CANCELLED, $window->status());
    }

    // --- Cancellation ---

    public function test_super_admin_can_cancel_window(): void
    {
        $this->actingAsSuperAdmin();
        $window = HistoricalEntryWindow::factory()->create();

        $this->service->cancelWindow($window, 'ยกเลิกเนื่องจากข้อมูลผิดพลาด');

        $window->refresh();
        $this->assertNotNull($window->cancelled_at);
        $this->assertEquals('ยกเลิกเนื่องจากข้อมูลผิดพลาด', $window->cancellation_reason);
    }

    public function test_admin_cannot_cancel_window(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->actingAsAdmin();
        $window = HistoricalEntryWindow::factory()->create();

        $this->service->cancelWindow($window, 'เหตุผล');
    }

    public function test_cancelling_window_does_not_change_year_status(): void
    {
        $this->actingAsSuperAdmin();
        $year = AcademicYear::factory()->closed()->create();
        $window = HistoricalEntryWindow::factory()->create(['academic_year_id' => $year->id]);

        $this->service->cancelWindow($window, 'เหตุผล');

        $year->refresh();
        $this->assertEquals('closed', $year->status);
    }

    public function test_window_does_not_change_current_academic_year_setting(): void
    {
        $this->actingAsSuperAdmin();
        $currentYear = AcademicYear::factory()->open()->create();
        $historicalYear = AcademicYear::factory()->closed()->create();

        AcademicCalendarSetting::create([
            'selection_mode' => 'manual',
            'manual_academic_year_id' => $currentYear->id,
        ]);

        $window = $this->service->openWindow([
            'academic_year_id' => $historicalYear->id,
            'academic_term_id' => null,
            'scope_type' => HistoricalEntryWindow::SCOPE_ALL,
            'opens_at' => now()->subHour(),
            'entry_closes_at' => now()->addDays(5),
            'review_closes_at' => now()->addDays(10),
            'reason' => 'เหตุผล',
        ], ['projects']);

        $calendarService = app(AcademicCalendarService::class);
        $this->assertEquals($currentYear->id, $calendarService->getCurrentYear()?->id);

        $this->service->cancelWindow($window, 'ยกเลิก');
        $this->assertEquals($currentYear->id, $calendarService->getCurrentYear()?->id);
    }

    // --- Scope: all ---

    public function test_scope_all_allows_any_user_linked_to_personnel(): void
    {
        $year = AcademicYear::factory()->closed()->create();
        $window = HistoricalEntryWindow::factory()->create(['academic_year_id' => $year->id]);
        $window->modules()->create(['module' => 'projects']);

        $user = User::factory()->create();
        Personnel::factory()->create(['user_id' => $user->id]);

        $this->assertTrue($this->service->canEnter($user, $year, null, 'projects'));
    }

    public function test_scope_all_denies_user_without_personnel_record(): void
    {
        $year = AcademicYear::factory()->closed()->create();
        $window = HistoricalEntryWindow::factory()->create(['academic_year_id' => $year->id]);
        $window->modules()->create(['module' => 'projects']);

        $user = User::factory()->create();

        $this->assertFalse($this->service->canEnter($user, $year, null, 'projects'));
    }

    // --- Scope: units ---

    public function test_scope_units_allows_personnel_in_scoped_unit(): void
    {
        $year = AcademicYear::factory()->closed()->create();
        $unit = OrganizationalUnit::factory()->create();

        $window = HistoricalEntryWindow::factory()->scopeUnits()->create(['academic_year_id' => $year->id]);
        $window->modules()->create(['module' => 'projects']);
        $window->units()->create(['organizational_unit_id' => $unit->id]);

        $user = User::factory()->create();
        $personnel = Personnel::factory()->create(['user_id' => $user->id]);
        PersonnelUnitAssignment::factory()->create([
            'personnel_id' => $personnel->id,
            'organizational_unit_id' => $unit->id,
        ]);

        $this->assertTrue($this->service->canEnter($user, $year, null, 'projects'));
    }

    public function test_scope_units_denies_personnel_in_other_unit(): void
    {
        $year = AcademicYear::factory()->closed()->create();
        $scopedUnit = OrganizationalUnit::factory()->create();
        $otherUnit = OrganizationalUnit::factory()->create();

        $window = HistoricalEntryWindow::factory()->scopeUnits()->create(['academic_year_id' => $year->id]);
        $window->modules()->create(['module' => 'projects']);
        $window->units()->create(['organizational_unit_id' => $scopedUnit->id]);

        $user = User::factory()->create();
        $personnel = Personnel::factory()->create(['user_id' => $user->id]);
        PersonnelUnitAssignment::factory()->create([
            'personnel_id' => $personnel->id,
            'organizational_unit_id' => $otherUnit->id,
        ]);

        $this->assertFalse($this->service->canEnter($user, $year, null, 'projects'));
    }

    public function test_scope_units_denies_personnel_without_current_assignment(): void
    {
        $year = AcademicYear::factory()->closed()->create();
        $unit = OrganizationalUnit::factory()->create();

        $window = HistoricalEntryWindow::factory()->scopeUnits()->create(['academic_year_id' => $year->id]);
        $window->modules()->create(['module' => 'projects']);
        $window->units()->create(['organizational_unit_id' => $unit->id]);

        $user = User::factory()->create();
        $personnel = Personnel::factory()->create(['user_id' => $user->id]);
        PersonnelUnitAssignment::factory()->ended()->create([
            'personnel_id' => $personnel->id,
            'organizational_unit_id' => $unit->id,
        ]);

        $this->assertFalse($this->service->canEnter($user, $year, null, 'projects'));
    }

    // --- Scope: personnel ---

    public function test_scope_personnel_allows_listed_personnel(): void
    {
        $year = AcademicYear::factory()->closed()->create();

        $window = HistoricalEntryWindow::factory()->scopePersonnel()->create(['academic_year_id' => $year->id]);
        $window->modules()->create(['module' => 'projects']);

        $user = User::factory()->create();
        $personnel = Personnel::factory()->create(['user_id' => $user->id]);
        $window->personnel()->create(['personnel_id' => $personnel->id]);

        $this->assertTrue($this->service->canEnter($user, $year, null, 'projects'));
    }

    public function test_scope_personnel_denies_unlisted_personnel(): void
    {
        $year = AcademicYear::factory()->closed()->create();

        $window = HistoricalEntryWindow::factory()->scopePersonnel()->create(['academic_year_id' => $year->id]);
        $window->modules()->create(['module' => 'projects']);

        $listedUser = User::factory()->create();
        $listedPersonnel = Personnel::factory()->create(['user_id' => $listedUser->id]);
        $window->personnel()->create(['personnel_id' => $listedPersonnel->id]);

        $otherUser = User::factory()->create();
        Personnel::factory()->create(['user_id' => $otherUser->id]);

        $this->assertFalse($this->service->canEnter($otherUser, $year, null, 'projects'));
    }

    // --- Global module coverage ---

    public function test_legacy_module_window_applies_to_every_supported_module(): void
    {
        $year = AcademicYear::factory()->closed()->create();
        $window = HistoricalEntryWindow::factory()->create(['academic_year_id' => $year->id]);
        $window->modules()->create(['module' => 'projects']);

        $user = User::factory()->create();
        Personnel::factory()->create(['user_id' => $user->id]);

        foreach (HistoricalEntryWindow::ALLOWED_MODULES as $module) {
            $this->assertTrue($this->service->canEnter($user, $year, null, $module));
        }
    }

    // --- Entry vs review period ---

    public function test_entry_denied_after_entry_closes_at_but_review_allowed(): void
    {
        $year = AcademicYear::factory()->closed()->create();
        $window = HistoricalEntryWindow::factory()->entryClosed()->create(['academic_year_id' => $year->id]);
        $window->modules()->create(['module' => 'projects']);

        $user = User::factory()->create();
        Personnel::factory()->create(['user_id' => $user->id]);

        $this->assertFalse($this->service->canEnter($user, $year, null, 'projects'));
        $this->assertTrue($this->service->canReview($user, $year, null, 'projects'));
    }

    public function test_read_only_after_review_closes_at(): void
    {
        $year = AcademicYear::factory()->closed()->create();
        $window = HistoricalEntryWindow::factory()->completed()->create(['academic_year_id' => $year->id]);
        $window->modules()->create(['module' => 'projects']);

        $user = User::factory()->create();
        Personnel::factory()->create(['user_id' => $user->id]);

        $this->assertFalse($this->service->canEnter($user, $year, null, 'projects'));
        $this->assertFalse($this->service->canReview($user, $year, null, 'projects'));
    }

    public function test_entry_denied_before_opens_at(): void
    {
        $year = AcademicYear::factory()->closed()->create();
        $window = HistoricalEntryWindow::factory()->scheduled()->create(['academic_year_id' => $year->id]);
        $window->modules()->create(['module' => 'projects']);

        $user = User::factory()->create();
        Personnel::factory()->create(['user_id' => $user->id]);

        $this->assertFalse($this->service->canEnter($user, $year, null, 'projects'));
        $this->assertFalse($this->service->canReview($user, $year, null, 'projects'));
    }

    public function test_cancelled_window_never_grants_access(): void
    {
        $year = AcademicYear::factory()->closed()->create();
        $window = HistoricalEntryWindow::factory()->cancelled()->create(['academic_year_id' => $year->id]);
        $window->modules()->create(['module' => 'projects']);

        $user = User::factory()->create();
        Personnel::factory()->create(['user_id' => $user->id]);

        $this->assertFalse($this->service->canEnter($user, $year, null, 'projects'));
        $this->assertFalse($this->service->canReview($user, $year, null, 'projects'));
    }

    // --- AcademicCalendarService integration ---

    public function test_academic_calendar_service_delegates_to_window_service_for_closed_year(): void
    {
        $year = AcademicYear::factory()->closed()->create();
        $window = HistoricalEntryWindow::factory()->create(['academic_year_id' => $year->id]);
        $window->modules()->create(['module' => 'projects']);

        $user = User::factory()->create();
        Personnel::factory()->create(['user_id' => $user->id]);

        $calendarService = app(AcademicCalendarService::class);

        $this->assertTrue($calendarService->canEnterHistoricalData($user, $year->id, null, 'projects'));
        $this->assertTrue($calendarService->canEnterHistoricalData($user, $year->id, null, 'trainings'));
        $this->assertTrue($calendarService->canEnterHistoricalData($user, $year->id, null, 'school_awards'));
    }

    public function test_academic_calendar_service_uses_normal_rules_for_open_year(): void
    {
        $year = AcademicYear::factory()->open()->create();
        $user = User::factory()->create();
        Personnel::factory()->create(['user_id' => $user->id]);

        $calendarService = app(AcademicCalendarService::class);

        $this->assertTrue($calendarService->canEnterHistoricalData($user, $year->id, null, 'projects'));
    }

    public function test_academic_calendar_service_denies_closed_year_without_window(): void
    {
        $year = AcademicYear::factory()->closed()->create();
        $user = User::factory()->create();
        Personnel::factory()->create(['user_id' => $user->id]);

        $calendarService = app(AcademicCalendarService::class);

        $this->assertFalse($calendarService->canEnterHistoricalData($user, $year->id, null, 'projects'));
    }

    // --- Events ---

    public function test_opened_event_dispatched_on_success(): void
    {
        Event::fake();

        $this->actingAsSuperAdmin();
        $year = AcademicYear::factory()->closed()->create();

        $window = $this->service->openWindow([
            'academic_year_id' => $year->id,
            'academic_term_id' => null,
            'scope_type' => HistoricalEntryWindow::SCOPE_ALL,
            'opens_at' => now()->subHour(),
            'entry_closes_at' => now()->addDays(5),
            'review_closes_at' => now()->addDays(10),
            'reason' => 'เหตุผล',
        ], ['projects']);

        Event::assertDispatched(HistoricalEntryWindowOpened::class, function ($event) use ($window, $year) {
            return $event->historicalEntryWindowId === $window->id
                && $event->academicYearId === $year->id;
        });
    }

    public function test_opened_event_not_dispatched_on_failure(): void
    {
        Event::fake();

        $this->actingAsSuperAdmin();
        $year = AcademicYear::factory()->open()->create();

        try {
            $this->service->openWindow([
                'academic_year_id' => $year->id,
                'academic_term_id' => null,
                'scope_type' => HistoricalEntryWindow::SCOPE_ALL,
                'opens_at' => now()->subHour(),
                'entry_closes_at' => now()->addDays(5),
                'review_closes_at' => now()->addDays(10),
                'reason' => 'เหตุผล',
            ], ['projects']);
        } catch (\InvalidArgumentException $e) {
            // expected
        }

        Event::assertNotDispatched(HistoricalEntryWindowOpened::class);
    }

    public function test_cancelled_event_dispatched_on_success(): void
    {
        Event::fake();

        $this->actingAsSuperAdmin();
        $window = HistoricalEntryWindow::factory()->create();

        $this->service->cancelWindow($window, 'ยกเลิก');

        Event::assertDispatched(HistoricalEntryWindowCancelled::class, function ($event) use ($window) {
            return $event->historicalEntryWindowId === $window->id;
        });
    }

    public function test_cancelled_event_not_dispatched_on_failure(): void
    {
        Event::fake();

        $this->actingAsAdmin();
        $window = HistoricalEntryWindow::factory()->create();

        try {
            $this->service->cancelWindow($window, 'ยกเลิก');
        } catch (\InvalidArgumentException $e) {
            // expected
        }

        Event::assertNotDispatched(HistoricalEntryWindowCancelled::class);
    }
}
