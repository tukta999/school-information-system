<?php

namespace Database\Seeders;

use App\Models\AcademicCalendarSetting;
use App\Models\AcademicYear;
use Illuminate\Database\Seeder;

class AcademicCalendarSeeder extends Seeder
{
    public function run(): void
    {
        $currentYearBe = (int) now()->year + 543;

        for ($yearBe = 2566; $yearBe <= $currentYearBe; $yearBe++) {
            $yearCe = $yearBe - 543;

            $academicYear = AcademicYear::firstOrCreate(
                ['year_be' => $yearBe],
                [
                    'year_ce' => $yearCe,
                    'start_date' => null,
                    'end_date' => null,
                    'status' => 'setup',
                    'notes' => null,
                ]
            );

            $academicYear->terms()->firstOrCreate(
                ['term_number' => 1],
                [
                    'start_date' => null,
                    'end_date' => null,
                    'status' => 'setup',
                ]
            );

            $academicYear->terms()->firstOrCreate(
                ['term_number' => 2],
                [
                    'start_date' => null,
                    'end_date' => null,
                    'status' => 'setup',
                ]
            );
        }

        if (! AcademicCalendarSetting::exists()) {
            AcademicCalendarSetting::create([
                'selection_mode' => 'auto',
                'manual_academic_year_id' => null,
                'updated_by' => null,
            ]);
        }
    }
}
