<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AcademicYearFactoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_year_be_and_year_ce_always_differ_by_543(): void
    {
        $year = AcademicYear::factory()->create();

        $this->assertEquals($year->year_be, $year->year_ce + 543);
    }

    public function test_factory_can_create_many_academic_years_without_collision(): void
    {
        $years = AcademicYear::factory()->count(50)->create();

        $this->assertCount(50, $years);

        $yearCeValues = $years->pluck('year_ce')->all();
        $yearBeValues = $years->pluck('year_be')->all();

        $this->assertCount(50, array_unique($yearCeValues));
        $this->assertCount(50, array_unique($yearBeValues));

        foreach ($years as $year) {
            $this->assertEquals($year->year_be, $year->year_ce + 543);
        }
    }

    public function test_factory_generated_years_do_not_collide_with_seeder_range(): void
    {
        $years = AcademicYear::factory()->count(10)->create();

        foreach ($years as $year) {
            $this->assertTrue(
                $year->year_be < AcademicYear::MIN_VALID_YEAR_BE || $year->year_be > AcademicYear::maxValidYearBe() + 100,
                "year_be {$year->year_be} ทับช่วงที่ AcademicCalendarSeeder ใช้จริง"
            );
        }
    }

    public function test_repeated_factory_creation_across_multiple_calls_stays_unique(): void
    {
        $batch1 = AcademicYear::factory()->count(5)->create();
        $batch2 = AcademicYear::factory()->count(5)->create();
        $batch3 = AcademicYear::factory()->count(5)->create();

        $allYearCe = $batch1->pluck('year_ce')
            ->merge($batch2->pluck('year_ce'))
            ->merge($batch3->pluck('year_ce'));

        $this->assertCount(15, $allYearCe->unique());
    }

    public function test_valid_year_scope_includes_2565_and_excludes_older_years(): void
    {
        $validYear = AcademicYear::create(['year_be' => 2565, 'status' => 'setup']);
        $invalidYear = AcademicYear::create(['year_be' => 2564, 'status' => 'setup']);

        $results = AcademicYear::validYear()->get();

        $this->assertTrue($results->contains('id', $validYear->id));
        $this->assertFalse($results->contains('id', $invalidYear->id));
    }
}
