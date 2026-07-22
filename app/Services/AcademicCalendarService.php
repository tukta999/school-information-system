<?php

namespace App\Services;

use App\Models\AcademicCalendarSetting;
use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\User;
use Carbon\Carbon;

class AcademicCalendarService
{
    public function __construct(
        private ?HistoricalEntryWindowService $historicalEntryWindowService = null,
    ) {
        $this->historicalEntryWindowService ??= app(HistoricalEntryWindowService::class);
    }

    public function getCurrentYear(): ?AcademicYear
    {
        $setting = AcademicCalendarSetting::first();

        if (! $setting) {
            return null;
        }

        if ($setting->selection_mode === 'manual') {
            $manualYear = $setting->manualAcademicYear;

            return $manualYear?->isOpen() ? $manualYear : null;
        }

        $today = Carbon::now('Asia/Bangkok')->toDateString();

        return AcademicYear::where('start_date', '<=', $today)
            ->where('end_date', '>=', $today)
            ->open()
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
        return AcademicYear::whereKey($academicYearId)->open()->exists();
    }

    public function canModifyTerm(int $academicTermId): bool
    {
        return ! $this->isTermClosed($academicTermId);
    }

    /**
     * ตรวจสอบว่า $user สามารถ create/update/attach/submit ข้อมูลของ $module
     * ในปี/ภาคเรียนที่ระบุได้หรือไม่ หากปี open ใช้กฎปกติ (canModifyYear/canModifyTerm)
     * หากปี closed จะถาม HistoricalEntryWindowService ว่ามีรอบ active ที่ user
     * อยู่ใน scope หรือไม่ ผลลัพธ์นี้เป็นเพียงข้อยกเว้นเรื่องปีปิด ผู้เรียกยังต้อง
     * ตรวจ Permission และ Ownership Policy ของโมดูลนั้นเองต่างหาก
     */
    public function canEnterHistoricalData(User $user, int $academicYearId, ?int $academicTermId, string $module, bool $bypassScope = false): bool
    {
        $year = AcademicYear::find($academicYearId);

        if (! $year) {
            return false;
        }

        if ($year->isSetup()) {
            if ($module === 'students') {
                return $user->hasRole('super_admin');
            }

            return ! $academicTermId || $this->canModifyTerm($academicTermId);
        }

        if ($year->isOpen()) {
            return $this->canModifyYear($academicYearId)
                && (! $academicTermId || $this->canModifyTerm($academicTermId));
        }

        if (! $year->isClosed()) {
            return false;
        }

        $term = $academicTermId ? AcademicTerm::find($academicTermId) : null;

        return $this->historicalEntryWindowService->canEnter($user, $year, $term, $module, $bypassScope);
    }

    /**
     * เหมือน canEnterHistoricalData แต่สำหรับช่วง review (approve/reject)
     * ซึ่งเปิดยาวกว่าช่วงกรอกข้อมูลปกติ (จนถึง review_closes_at)
     */
    public function canReviewHistoricalData(User $user, int $academicYearId, ?int $academicTermId, string $module): bool
    {
        $year = AcademicYear::find($academicYearId);

        if (! $year) {
            return false;
        }

        if ($year->isSetup()) {
            return $module !== 'students'
                && (! $academicTermId || $this->canModifyTerm($academicTermId));
        }

        if ($year->isOpen()) {
            return $this->canModifyYear($academicYearId)
                && (! $academicTermId || $this->canModifyTerm($academicTermId));
        }

        if (! $year->isClosed()) {
            return false;
        }

        $term = $academicTermId ? AcademicTerm::find($academicTermId) : null;

        return $this->historicalEntryWindowService->canReview($user, $year, $term, $module);
    }
}
