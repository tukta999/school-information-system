<?php

namespace Database\Seeders;

use App\Models\AcademicCalendarSetting;
use App\Models\AcademicYear;
use App\Models\School;
use Illuminate\Database\Seeder;

class AcademicCalendarSeeder extends Seeder
{
    public function run(): void
    {
        $defaultSchool = School::query()->default()->active()->firstOrFail();
        $currentYearBe = AcademicYear::currentYearBe();
        $maxYearBe = AcademicYear::maxValidYearBe();

        for ($yearBe = AcademicYear::MIN_VALID_YEAR_BE; $yearBe <= $maxYearBe; $yearBe++) {
            $yearCe = $yearBe - 543;
            $status = match (true) {
                $yearBe < $currentYearBe => AcademicYear::STATUS_CLOSED,
                $yearBe === $currentYearBe && ! AcademicYear::open()->exists() => AcademicYear::STATUS_OPEN,
                default => AcademicYear::STATUS_SETUP,
            };

            $academicYear = AcademicYear::firstOrCreate(
                ['year_be' => $yearBe],
                [
                    'year_ce' => $yearCe,
                    'school_id' => $defaultSchool->id,
                    'start_date' => null,
                    'end_date' => null,
                    'status' => $status,
                    'closed_at' => $status === AcademicYear::STATUS_CLOSED ? now() : null,
                    'notes' => null,
                ]
            );

            $termStatus = $academicYear->isClosed()
                ? AcademicYear::STATUS_CLOSED
                : AcademicYear::STATUS_SETUP;

            $academicYear->terms()->firstOrCreate(
                ['term_number' => 1],
                [
                    'start_date' => null,
                    'end_date' => null,
                    'status' => $termStatus,
                ]
            );

            $academicYear->terms()->firstOrCreate(
                ['term_number' => 2],
                [
                    'start_date' => null,
                    'end_date' => null,
                    'status' => $termStatus,
                ]
            );
        }

        if (! AcademicCalendarSetting::exists()) {
            $currentYear = AcademicYear::where('year_be', $currentYearBe)->open()->first();

            AcademicCalendarSetting::create([
                'selection_mode' => $currentYear ? 'manual' : 'auto',
                'manual_academic_year_id' => $currentYear?->id,
                'updated_by' => null,
            ]);
        }
    }
}
