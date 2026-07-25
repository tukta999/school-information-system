<?php

namespace Tests\Feature;

use App\Models\AcademicCalendarSetting;
use App\Models\AcademicYear;
use App\Models\HistoricalEntryWindow;
use App\Models\User;
use App\Services\AcademicCalendarService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AcademicYearManagementControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_only_super_admin_can_access_academic_year_settings(): void
    {
        AcademicYear::create([
            'year_be' => AcademicYear::MIN_VALID_YEAR_BE,
            'status' => AcademicYear::STATUS_CLOSED,
        ]);

        $admin = $this->userWithRole('admin');
        $superAdmin = $this->userWithRole('super_admin');

        $this->actingAs($admin)
            ->get(route('settings.academic-years.index'))
            ->assertForbidden();

        $this->actingAs($superAdmin)
            ->get(route('settings.academic-years.index'))
            ->assertOk()
            ->assertSee('ปีการศึกษา');
    }

    public function test_super_admin_can_open_setup_year_and_it_becomes_current(): void
    {
        $superAdmin = $this->userWithRole('super_admin');
        $year = AcademicYear::create([
            'year_be' => AcademicYear::maxValidYearBe(),
            'status' => AcademicYear::STATUS_SETUP,
        ]);

        $this->actingAs($superAdmin)
            ->post(route('settings.academic-years.open', $year))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(AcademicYear::STATUS_OPEN, $year->fresh()->status);
        $this->assertDatabaseHas('academic_calendar_settings', [
            'selection_mode' => 'manual',
            'manual_academic_year_id' => $year->id,
            'updated_by' => $superAdmin->id,
        ]);
        $this->assertSame($year->id, app(AcademicCalendarService::class)->getCurrentYear()?->id);
    }

    public function test_opening_a_second_year_is_blocked(): void
    {
        $superAdmin = $this->userWithRole('super_admin');
        $openYear = AcademicYear::create([
            'year_be' => AcademicYear::currentYearBe(),
            'status' => AcademicYear::STATUS_OPEN,
        ]);
        $setupYear = AcademicYear::create([
            'year_be' => AcademicYear::maxValidYearBe(),
            'status' => AcademicYear::STATUS_SETUP,
        ]);

        $this->actingAs($superAdmin)
            ->post(route('settings.academic-years.open', $setupYear))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(AcademicYear::STATUS_OPEN, $openYear->fresh()->status);
        $this->assertSame(AcademicYear::STATUS_SETUP, $setupYear->fresh()->status);
    }

    public function test_closing_year_locks_terms_and_clears_current_year(): void
    {
        $superAdmin = $this->userWithRole('super_admin');
        $year = AcademicYear::create([
            'year_be' => AcademicYear::currentYearBe(),
            'status' => AcademicYear::STATUS_OPEN,
        ]);
        $term = $year->terms()->create([
            'term_number' => 1,
            'status' => AcademicYear::STATUS_SETUP,
        ]);
        AcademicCalendarSetting::create([
            'selection_mode' => 'manual',
            'manual_academic_year_id' => $year->id,
        ]);

        $this->actingAs($superAdmin)
            ->post(route('settings.academic-years.close', $year))
            ->assertRedirect()
            ->assertSessionHas('success');

        $year->refresh();
        $this->assertTrue($year->isClosed());
        $this->assertSame($superAdmin->id, $year->closed_by);
        $this->assertNotNull($year->closed_at);
        $this->assertSame(AcademicYear::STATUS_CLOSED, $term->fresh()->status);
        $this->assertNull(AcademicCalendarSetting::first()->manual_academic_year_id);
        $this->assertNull(app(AcademicCalendarService::class)->getCurrentYear());
    }

    public function test_closed_year_cannot_be_reopened_directly(): void
    {
        $superAdmin = $this->userWithRole('super_admin');
        $year = AcademicYear::create([
            'year_be' => AcademicYear::MIN_VALID_YEAR_BE,
            'status' => AcademicYear::STATUS_CLOSED,
            'closed_at' => now(),
        ]);

        $this->actingAs($superAdmin)
            ->post(route('settings.academic-years.open', $year))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertTrue($year->fresh()->isClosed());
    }

    public function test_year_date_ranges_cannot_overlap(): void
    {
        $superAdmin = $this->userWithRole('super_admin');
        AcademicYear::create([
            'year_be' => 2565,
            'status' => AcademicYear::STATUS_CLOSED,
            'start_date' => '2022-05-01',
            'end_date' => '2023-03-31',
        ]);
        $year = AcademicYear::create([
            'year_be' => 2566,
            'status' => AcademicYear::STATUS_CLOSED,
        ]);

        $this->actingAs($superAdmin)
            ->patch(route('settings.academic-years.update', $year), [
                'start_date' => '2023-03-01',
                'end_date' => '2024-03-31',
                'notes' => null,
            ])
            ->assertSessionHasErrors('start_date');

        $this->assertNull($year->fresh()->start_date);
    }

    public function test_super_admin_can_open_and_cancel_global_historical_window(): void
    {
        $superAdmin = $this->userWithRole('super_admin');
        $year = AcademicYear::create([
            'year_be' => AcademicYear::MIN_VALID_YEAR_BE,
            'status' => AcademicYear::STATUS_CLOSED,
            'closed_at' => now(),
        ]);

        $this->actingAs($superAdmin)
            ->post(route('settings.academic-years.historical-entry-windows.store', $year), [
                'opens_at' => now()->subMinute()->format('Y-m-d H:i:s'),
                'entry_closes_at' => now()->addDays(7)->format('Y-m-d H:i:s'),
                'reason' => 'เปิดบันทึกข้อมูลย้อนหลังทั้งระบบ',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $window = HistoricalEntryWindow::firstOrFail();
        $this->assertSame($year->id, $window->academic_year_id);
        $this->assertSame(HistoricalEntryWindow::SCOPE_ALL, $window->scope_type);
        $this->assertSame($superAdmin->id, $window->created_by);
        $this->assertTrue($window->entry_closes_at->equalTo($window->review_closes_at));
        $this->assertEqualsCanonicalizing(
            HistoricalEntryWindow::ALLOWED_MODULES,
            $window->modules()->pluck('module')->all(),
        );

        $calendar = app(AcademicCalendarService::class);
        foreach (HistoricalEntryWindow::ALLOWED_MODULES as $module) {
            $this->assertTrue($calendar->canEnterHistoricalData($superAdmin, $year->id, null, $module));
        }

        $this->actingAs($superAdmin)
            ->get(route('settings.academic-years.show', $year))
            ->assertOk()
            ->assertSee('มีรอบย้อนหลังที่ยังไม่สิ้นสุด')
            ->assertDontSee('name="opens_at"', false);

        $this->actingAs($superAdmin)
            ->patch(route('settings.academic-years.historical-entry-windows.cancel', [$year, $window]), [
                'cancellation_reason' => 'ยกเลิกเพื่อแก้ไขช่วงเวลา',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $window->refresh();
        $this->assertNotNull($window->cancelled_at);
        $this->assertSame($superAdmin->id, $window->cancelled_by);

        foreach (HistoricalEntryWindow::ALLOWED_MODULES as $module) {
            $this->assertFalse($calendar->canEnterHistoricalData($superAdmin, $year->id, null, $module));
        }
    }

    public function test_setup_year_student_changes_are_limited_to_super_admin(): void
    {
        $year = AcademicYear::create([
            'year_be' => AcademicYear::maxValidYearBe(),
            'status' => AcademicYear::STATUS_SETUP,
        ]);
        $admin = $this->userWithRole('admin');
        $superAdmin = $this->userWithRole('super_admin');
        $calendar = app(AcademicCalendarService::class);

        $this->assertFalse($calendar->canEnterHistoricalData($admin, $year->id, null, 'students'));
        $this->assertTrue($calendar->canEnterHistoricalData($superAdmin, $year->id, null, 'students'));
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }
}
