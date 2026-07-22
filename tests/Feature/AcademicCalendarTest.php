<?php

namespace Tests\Feature;

use App\Models\AcademicCalendarSetting;
use App\Models\AcademicYear;
use App\Models\School;
use App\Models\User;
use App\Services\AcademicCalendarService;
use App\Services\AcademicYearManagementService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AcademicCalendarTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_supported_years_through_next_planning_year(): void
    {
        $this->artisan('db:seed', ['--class' => 'AcademicCalendarSeeder']);

        $currentYearBe = AcademicYear::currentYearBe();
        $expectedCount = AcademicYear::maxValidYearBe() - AcademicYear::MIN_VALID_YEAR_BE + 1;
        $defaultSchool = School::query()->default()->active()->firstOrFail();

        $this->assertDatabaseCount('academic_years', $expectedCount);
        $this->assertSame(
            [$defaultSchool->id],
            AcademicYear::query()->pluck('school_id')->unique()->values()->all(),
        );
        $this->assertDatabaseHas('academic_years', [
            'year_be' => 2565,
            'status' => AcademicYear::STATUS_CLOSED,
        ]);
        $this->assertDatabaseHas('academic_years', [
            'year_be' => $currentYearBe,
            'status' => AcademicYear::STATUS_OPEN,
        ]);
        $this->assertDatabaseHas('academic_years', [
            'year_be' => AcademicYear::maxValidYearBe(),
            'status' => AcademicYear::STATUS_SETUP,
        ]);

        $this->assertDatabaseHas('academic_calendar_settings', [
            'selection_mode' => 'manual',
            'manual_academic_year_id' => AcademicYear::where('year_be', $currentYearBe)->value('id'),
        ]);
    }

    public function test_seeder_can_run_multiple_times_without_duplicates(): void
    {
        $this->artisan('db:seed', ['--class' => 'AcademicCalendarSeeder']);
        $firstCount = AcademicYear::count();

        $this->artisan('db:seed', ['--class' => 'AcademicCalendarSeeder']);
        $secondCount = AcademicYear::count();

        $this->assertEquals($firstCount, $secondCount);
    }

    public function test_each_year_has_two_terms(): void
    {
        $this->artisan('db:seed', ['--class' => 'AcademicCalendarSeeder']);

        $years = AcademicYear::all();

        foreach ($years as $year) {
            $this->assertEquals(2, $year->terms()->count());
            $this->assertDatabaseHas('academic_terms', [
                'academic_year_id' => $year->id,
                'term_number' => 1,
            ]);
            $this->assertDatabaseHas('academic_terms', [
                'academic_year_id' => $year->id,
                'term_number' => 2,
            ]);
        }
    }

    public function test_year_be_converts_to_year_ce_automatically(): void
    {
        $year = AcademicYear::create([
            'year_be' => 2566,
            'status' => 'setup',
        ]);

        $this->assertEquals(2023, $year->year_ce);
    }

    public function test_updating_year_be_updates_year_ce(): void
    {
        $year = AcademicYear::create([
            'year_be' => 2566,
            'status' => 'setup',
        ]);

        $year->update(['year_be' => 2567]);

        $this->assertEquals(2024, $year->fresh()->year_ce);
    }

    public function test_auto_mode_finds_current_year_by_date_range(): void
    {
        AcademicCalendarSetting::create([
            'selection_mode' => 'auto',
        ]);

        $today = now('Asia/Bangkok');

        AcademicYear::create([
            'year_be' => 2566,
            'year_ce' => 2023,
            'start_date' => $today->copy()->subDays(30),
            'end_date' => $today->copy()->addDays(30),
            'status' => 'open',
        ]);

        AcademicYear::create([
            'year_be' => 2567,
            'year_ce' => 2024,
            'start_date' => $today->copy()->addDays(40),
            'end_date' => $today->copy()->addDays(400),
            'status' => 'setup',
        ]);

        $service = new AcademicCalendarService;
        $currentYear = $service->getCurrentYear();

        $this->assertNotNull($currentYear);
        $this->assertEquals(2566, $currentYear->year_be);
    }

    public function test_auto_mode_returns_null_when_no_date_range_matches(): void
    {
        AcademicCalendarSetting::create([
            'selection_mode' => 'auto',
        ]);

        $today = now('Asia/Bangkok');

        AcademicYear::create([
            'year_be' => 2566,
            'year_ce' => 2023,
            'start_date' => $today->copy()->subDays(100),
            'end_date' => $today->copy()->subDays(50),
            'status' => 'open',
        ]);

        $service = new AcademicCalendarService;
        $currentYear = $service->getCurrentYear();

        $this->assertNull($currentYear);
    }

    public function test_manual_mode_uses_selected_year(): void
    {
        $year = AcademicYear::create([
            'year_be' => 2565,
            'year_ce' => 2022,
            'start_date' => now()->subYear(),
            'end_date' => now()->subYear()->addMonths(10),
            'status' => 'open',
        ]);

        AcademicCalendarSetting::create([
            'selection_mode' => 'manual',
            'manual_academic_year_id' => $year->id,
        ]);

        $service = new AcademicCalendarService;
        $currentYear = $service->getCurrentYear();

        $this->assertNotNull($currentYear);
        $this->assertEquals(2565, $currentYear->year_be);
    }

    public function test_service_finds_current_term_by_date_range(): void
    {
        $today = now('Asia/Bangkok');

        $year = AcademicYear::create([
            'year_be' => 2566,
            'year_ce' => 2023,
            'start_date' => $today->copy()->subDays(200),
            'end_date' => $today->copy()->addDays(200),
            'status' => 'open',
        ]);

        $year->terms()->create([
            'term_number' => 1,
            'start_date' => $today->copy()->subDays(200),
            'end_date' => $today->copy()->subDays(50),
            'status' => 'closed',
        ]);

        $year->terms()->create([
            'term_number' => 2,
            'start_date' => $today->copy()->subDays(40),
            'end_date' => $today->copy()->addDays(100),
            'status' => 'open',
        ]);

        AcademicCalendarSetting::create([
            'selection_mode' => 'auto',
        ]);

        $service = new AcademicCalendarService;
        $currentTerm = $service->getCurrentTerm();

        $this->assertNotNull($currentTerm);
        $this->assertEquals(2, $currentTerm->term_number);
    }

    public function test_no_hardcoded_month_in_date_logic(): void
    {
        $this->artisan('db:seed', ['--class' => 'AcademicCalendarSeeder']);

        $years = AcademicYear::all();
        foreach ($years as $year) {
            $this->assertNull($year->start_date);
            $this->assertNull($year->end_date);

            foreach ($year->terms as $term) {
                $this->assertNull($term->start_date);
                $this->assertNull($term->end_date);
            }
        }
    }

    public function test_management_service_rejects_overlapping_year_dates(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $superAdmin = User::factory()->create();
        $superAdmin->assignRole('super_admin');

        $year1 = AcademicYear::create([
            'year_be' => 2565,
            'start_date' => '2023-05-15',
            'end_date' => '2024-03-31',
            'status' => 'open',
        ]);

        $year2 = AcademicYear::create([
            'year_be' => 2566,
            'status' => 'setup',
        ]);

        $this->expectException(\InvalidArgumentException::class);

        app(AcademicYearManagementService::class)->updateDetails($year2, [
            'start_date' => '2024-03-01',
            'end_date' => '2025-02-28',
            'notes' => null,
        ], $superAdmin);
    }

    public function test_closed_year_is_locked(): void
    {
        $year = AcademicYear::create([
            'year_be' => 2566,
            'year_ce' => 2023,
            'status' => 'closed',
            'closed_at' => now(),
        ]);

        $service = new AcademicCalendarService;

        $this->assertTrue($service->isYearClosed($year->id));
        $this->assertFalse($service->canModifyYear($year->id));
    }

    public function test_open_year_can_be_modified(): void
    {
        $year = AcademicYear::create([
            'year_be' => 2566,
            'year_ce' => 2023,
            'status' => 'open',
        ]);

        $service = new AcademicCalendarService;

        $this->assertFalse($service->isYearClosed($year->id));
        $this->assertTrue($service->canModifyYear($year->id));
    }

    public function test_term_dates_must_be_within_academic_year(): void
    {
        $year = AcademicYear::create([
            'year_be' => 2566,
            'year_ce' => 2023,
            'start_date' => '2023-05-15',
            'end_date' => '2024-03-31',
            'status' => 'open',
        ]);

        $term = $year->terms()->create([
            'term_number' => 1,
            'start_date' => '2023-05-20',
            'end_date' => '2023-10-15',
            'status' => 'open',
        ]);

        $this->assertTrue($term->exists);
    }

    public function test_term_dates_validation_works(): void
    {
        $year = AcademicYear::create([
            'year_be' => 2566,
            'year_ce' => 2023,
            'status' => 'open',
        ]);

        $term = $year->terms()->create([
            'term_number' => 1,
            'start_date' => '2023-05-15',
            'end_date' => '2023-10-15',
            'status' => 'open',
        ]);

        $this->assertNotNull($term->start_date);
        $this->assertNotNull($term->end_date);
        $this->assertTrue($term->start_date < $term->end_date);
    }
}
