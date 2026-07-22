<?php

namespace App\Services;

use App\Models\AcademicCalendarSetting;
use App\Models\AcademicYear;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

class AcademicYearManagementService
{
    public function updateDetails(AcademicYear $academicYear, array $data, User $actor): AcademicYear
    {
        $this->authorizeManage($actor);
        $this->assertSupportedYear($academicYear);

        $startDate = $data['start_date'] ?? null;
        $endDate = $data['end_date'] ?? null;

        if (($startDate === null) !== ($endDate === null)) {
            throw new InvalidArgumentException('ต้องระบุวันเริ่มต้นและวันสิ้นสุดพร้อมกัน');
        }

        if ($startDate !== null && $endDate !== null) {
            $start = Carbon::parse($startDate)->startOfDay();
            $end = Carbon::parse($endDate)->startOfDay();

            if (! $start->lt($end)) {
                throw new InvalidArgumentException('วันเริ่มต้นต้องมาก่อนวันสิ้นสุด');
            }

            $overlapsAnotherYear = AcademicYear::query()
                ->whereKeyNot($academicYear->id)
                ->whereNotNull('start_date')
                ->whereNotNull('end_date')
                ->whereDate('start_date', '<=', $end->toDateString())
                ->whereDate('end_date', '>=', $start->toDateString())
                ->exists();

            if ($overlapsAnotherYear) {
                throw new InvalidArgumentException('ช่วงวันที่ทับกับปีการศึกษาอื่น');
            }
        }

        $academicYear->update([
            'start_date' => $startDate,
            'end_date' => $endDate,
            'notes' => $data['notes'] ?? null,
        ]);

        return $academicYear->fresh();
    }

    public function openYear(AcademicYear $academicYear, User $actor): AcademicYear
    {
        $this->authorizeManage($actor);
        $this->assertSupportedYear($academicYear);

        return DB::transaction(function () use ($academicYear, $actor) {
            $year = AcademicYear::query()->lockForUpdate()->findOrFail($academicYear->id);

            if ($year->isClosed()) {
                throw new InvalidArgumentException('ปีที่ปิดแล้วไม่สามารถเปิดกลับโดยตรง ให้ใช้รอบแก้ไขข้อมูลย้อนหลัง');
            }

            $otherOpenYear = AcademicYear::query()
                ->open()
                ->whereKeyNot($year->id)
                ->lockForUpdate()
                ->first();

            if ($otherOpenYear) {
                throw new InvalidArgumentException("ต้องปิดปีการศึกษา {$otherOpenYear->year_be} ก่อนเปิดปีใหม่");
            }

            if (! $year->isOpen()) {
                $year->update([
                    'status' => AcademicYear::STATUS_OPEN,
                    'closed_at' => null,
                    'closed_by' => null,
                ]);
            }

            $this->setManualCurrentYear($year, $actor);

            return $year->fresh();
        });
    }

    public function closeYear(AcademicYear $academicYear, User $actor): AcademicYear
    {
        $this->authorizeManage($actor);
        $this->assertSupportedYear($academicYear);

        return DB::transaction(function () use ($academicYear, $actor) {
            $year = AcademicYear::query()->lockForUpdate()->findOrFail($academicYear->id);

            if ($year->isClosed()) {
                throw new InvalidArgumentException('ปีการศึกษานี้ปิดอยู่แล้ว');
            }

            $closedAt = now();

            $year->update([
                'status' => AcademicYear::STATUS_CLOSED,
                'closed_at' => $closedAt,
                'closed_by' => $actor->id,
            ]);

            $year->terms()->where('status', '!=', AcademicYear::STATUS_CLOSED)->update([
                'status' => AcademicYear::STATUS_CLOSED,
                'closed_at' => $closedAt,
                'closed_by' => $actor->id,
                'updated_at' => $closedAt,
            ]);

            $setting = AcademicCalendarSetting::query()->lockForUpdate()->first();

            if ($setting?->manual_academic_year_id === $year->id) {
                $setting->update([
                    'selection_mode' => 'manual',
                    'manual_academic_year_id' => null,
                    'updated_by' => $actor->id,
                ]);
            }

            return $year->fresh();
        });
    }

    public function setCurrentYear(AcademicYear $academicYear, User $actor): AcademicYear
    {
        $this->authorizeManage($actor);
        $this->assertSupportedYear($academicYear);

        if (! $academicYear->isOpen()) {
            throw new InvalidArgumentException('ตั้งเป็นปีปัจจุบันได้เฉพาะปีที่เปิดใช้งาน');
        }

        $otherOpenYear = AcademicYear::query()
            ->open()
            ->whereKeyNot($academicYear->id)
            ->first();

        if ($otherOpenYear) {
            throw new InvalidArgumentException("พบปีการศึกษา {$otherOpenYear->year_be} ที่เปิดใช้งานพร้อมกัน กรุณาปิดให้เหลือหนึ่งปีก่อน");
        }

        DB::transaction(fn () => $this->setManualCurrentYear($academicYear, $actor));

        return $academicYear->fresh();
    }

    private function setManualCurrentYear(AcademicYear $academicYear, User $actor): void
    {
        $setting = AcademicCalendarSetting::query()->lockForUpdate()->first();

        if (! $setting) {
            AcademicCalendarSetting::create([
                'selection_mode' => 'manual',
                'manual_academic_year_id' => $academicYear->id,
                'updated_by' => $actor->id,
            ]);

            return;
        }

        $setting->update([
            'selection_mode' => 'manual',
            'manual_academic_year_id' => $academicYear->id,
            'updated_by' => $actor->id,
        ]);
    }

    private function assertSupportedYear(AcademicYear $academicYear): void
    {
        if (! $academicYear->isValidYear()) {
            throw new InvalidArgumentException(
                'จัดการได้เฉพาะปีการศึกษา '.AcademicYear::MIN_VALID_YEAR_BE.' ถึง '.AcademicYear::maxValidYearBe()
            );
        }
    }

    private function authorizeManage(User $actor): void
    {
        if (! Gate::forUser($actor)->allows('academic-years.manage')) {
            throw new InvalidArgumentException('ไม่มีสิทธิ์จัดการปีการศึกษา');
        }
    }
}
