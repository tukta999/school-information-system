<?php

namespace App\Services;

use App\Models\AcademicCalendarSetting;
use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use Carbon\Carbon;

class AcademicCalendarService
{
    public function getCurrentYear(): ?AcademicYear
    {
        $setting = AcademicCalendarSetting::first();

        if (! $setting) {
            return null;
        }

        if ($setting->selection_mode === 'manual') {
            return $setting->manualAcademicYear;
        }

        $today = Carbon::now('Asia/Bangkok')->toDateString();

        return AcademicYear::where('start_date', '<=', $today)
            ->where('end_date', '>=', $today)
            ->first();
    }

    public function getCurrentTerm(): ?AcademicTerm
    {
        $currentYear = $this->getCurrentYear();

        if (! $currentYear) {
            return null;
        }

        $today = Carbon::now('Asia/Bangkok')->toDateString();

        return $currentYear->terms()
            ->where('start_date', '<=', $today)
            ->where('end_date', '>=', $today)
            ->first();
    }

    public function isYearClosed(int $academicYearId): bool
    {
        $year = AcademicYear::find($academicYearId);

        return $year && $year->isClosed();
    }

    public function isTermClosed(int $academicTermId): bool
    {
        $term = AcademicTerm::find($academicTermId);

        return $term && $term->isClosed();
    }

    public function canModifyYear(int $academicYearId): bool
    {
        return ! $this->isYearClosed($academicYearId);
    }

    public function canModifyTerm(int $academicTermId): bool
    {
        return ! $this->isTermClosed($academicTermId);
    }
}
