<?php

namespace App\Services;

use App\Events\HistoricalEntryWindowCancelled;
use App\Events\HistoricalEntryWindowOpened;
use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\HistoricalEntryWindow;
use App\Models\HistoricalEntryWindowModule;
use App\Models\HistoricalEntryWindowPersonnel;
use App\Models\HistoricalEntryWindowUnit;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

class HistoricalEntryWindowService
{
    public function openWindow(array $data, array $modules, array $unitIds = [], array $personnelIds = []): HistoricalEntryWindow
    {
        $this->authorizeManage();

        if (empty($modules)) {
            throw new InvalidArgumentException('At least one module must be selected for the window.');
        }

        foreach ($modules as $module) {
            if (! in_array($module, HistoricalEntryWindow::ALLOWED_MODULES, true)) {
                throw new InvalidArgumentException("Module '{$module}' is not in the allowlist.");
            }
        }

        $scopeType = $data['scope_type'] ?? null;

        if (! in_array($scopeType, HistoricalEntryWindow::ALLOWED_SCOPE_TYPES, true)) {
            throw new InvalidArgumentException('Invalid scope_type for historical entry window.');
        }

        if ($scopeType === HistoricalEntryWindow::SCOPE_UNITS && empty($unitIds)) {
            throw new InvalidArgumentException('At least one organizational unit must be selected for unit-scoped windows.');
        }

        if ($scopeType === HistoricalEntryWindow::SCOPE_PERSONNEL && empty($personnelIds)) {
            throw new InvalidArgumentException('At least one personnel must be selected for personnel-scoped windows.');
        }

        $year = AcademicYear::find($data['academic_year_id'] ?? null);

        if (! $year || ! $year->isClosed()) {
            throw new InvalidArgumentException('Historical entry windows can only be created for a closed academic year.');
        }

        if (! empty($data['academic_term_id'])) {
            $term = AcademicTerm::find($data['academic_term_id']);
            if (! $term || $term->academic_year_id !== $year->id) {
                throw new InvalidArgumentException('The selected term must belong to the same academic year.');
            }
        }

        if (empty($data['reason'])) {
            throw new InvalidArgumentException('Reason is required to open a historical entry window.');
        }

        if (empty($data['opens_at']) || empty($data['entry_closes_at']) || empty($data['review_closes_at'])) {
            throw new InvalidArgumentException('opens_at, entry_closes_at, and review_closes_at are required.');
        }

        $opensAt = Carbon::parse($data['opens_at']);
        $entryClosesAt = Carbon::parse($data['entry_closes_at']);
        $reviewClosesAt = Carbon::parse($data['review_closes_at']);

        if (! $opensAt->lt($entryClosesAt)) {
            throw new InvalidArgumentException('opens_at must be before entry_closes_at.');
        }

        if ($entryClosesAt->gt($reviewClosesAt)) {
            throw new InvalidArgumentException('entry_closes_at must not be after review_closes_at.');
        }

        foreach ($modules as $module) {
            $overlappingWindow = HistoricalEntryWindow::query()
                ->notCancelled()
                ->forYear($year->id)
                ->when(
                    ! empty($data['academic_term_id']),
                    fn ($query) => $query->where(function ($termQuery) use ($data) {
                        $termQuery->whereNull('academic_term_id')
                            ->orWhere('academic_term_id', $data['academic_term_id']);
                    }),
                )
                ->whereHas('modules', fn ($query) => $query->where('module', $module))
                ->where('opens_at', '<', $reviewClosesAt)
                ->where('review_closes_at', '>', $opensAt)
                ->exists();

            if ($overlappingWindow) {
                throw new InvalidArgumentException('An overlapping historical entry window already exists for this module.');
            }
        }

        $window = DB::transaction(function () use ($data, $modules, $unitIds, $personnelIds) {
            $window = HistoricalEntryWindow::create([
                ...$data,
                'created_by' => Auth::id(),
            ]);

            foreach ($modules as $module) {
                HistoricalEntryWindowModule::create([
                    'historical_entry_window_id' => $window->id,
                    'module' => $module,
                ]);
            }

            foreach ($unitIds as $unitId) {
                HistoricalEntryWindowUnit::create([
                    'historical_entry_window_id' => $window->id,
                    'organizational_unit_id' => $unitId,
                ]);
            }

            foreach ($personnelIds as $personnelId) {
                HistoricalEntryWindowPersonnel::create([
                    'historical_entry_window_id' => $window->id,
                    'personnel_id' => $personnelId,
                ]);
            }

            return $window;
        });

        HistoricalEntryWindowOpened::dispatch(
            $window->id,
            $window->academic_year_id,
            Auth::id(),
            $window->scope_type,
            $window->reason,
        );

        return $window;
    }

    public function cancelWindow(HistoricalEntryWindow $window, string $reason): bool
    {
        $this->authorizeManage();

        if (empty($reason)) {
            throw new InvalidArgumentException('Cancellation reason is required.');
        }

        if ($window->isCancelled()) {
            throw new InvalidArgumentException('This historical entry window is already cancelled.');
        }

        if (! in_array($window->status(), [HistoricalEntryWindow::STATUS_SCHEDULED, HistoricalEntryWindow::STATUS_ACTIVE], true)) {
            throw new InvalidArgumentException('Only scheduled or active historical entry windows can be cancelled.');
        }

        DB::transaction(function () use ($window, $reason) {
            $window->update([
                'cancelled_at' => now(),
                'cancelled_by' => Auth::id(),
                'cancellation_reason' => $reason,
            ]);
        });

        HistoricalEntryWindowCancelled::dispatch(
            $window->id,
            $window->academic_year_id,
            Auth::id(),
            $reason,
        );

        return true;
    }

    /**
     * ตรวจว่า $user (ผู้กรอก/แก้ไข/submit) อยู่ใน scope ของรอบ active สำหรับการกรอกข้อมูลหรือไม่
     * ใช้กับ create/update/attach/submit เท่านั้น — scope_type (all/units/personnel) จำกัดเฉพาะ
     * operation เหล่านี้ ไม่ใช้จำกัดผู้ review/approve/reject
     */
    public function canEnter(User $user, AcademicYear $year, ?AcademicTerm $term, string $module, bool $bypassScope = false): bool
    {
        $windows = $this->findWindowsInTimeRange($year, $term, $module, forReview: false);

        if ($bypassScope || $user->hasRole('super_admin')) {
            return $windows->isNotEmpty();
        }

        foreach ($windows as $window) {
            if ($this->userMatchesScope($user, $window)) {
                return true;
            }
        }

        return false;
    }

    /**
     * ตรวจว่ามีรอบ active ที่ยังอยู่ในช่วง review (ก่อน review_closes_at) ตรงกับ
     * ปี/ภาคเรียน/module หรือไม่ — ไม่ตรวจ Personnel/Unit scope ของรอบ เพราะ scope_type
     * จำกัดเฉพาะผู้กรอกข้อมูล ไม่ใช่ผู้ review/approve/reject
     * ผู้เรียกยังต้องตรวจ Permission (เช่น teaching-loads.approve) ของ $user เองต่างหาก
     */
    public function canReview(User $user, AcademicYear $year, ?AcademicTerm $term, string $module): bool
    {
        return $this->findWindowsInTimeRange($year, $term, $module, forReview: true)->isNotEmpty();
    }

    private function findWindowsInTimeRange(AcademicYear $year, ?AcademicTerm $term, string $module, bool $forReview)
    {
        if (! in_array($module, HistoricalEntryWindow::ALLOWED_MODULES, true)) {
            return collect();
        }

        $now = now();

        $query = HistoricalEntryWindow::query()
            ->notCancelled()
            ->forYear($year->id)
            ->where('opens_at', '<=', $now)
            ->whereHas('modules', function ($q) use ($module) {
                $q->where('module', $module);
            });

        $query->where(function ($q) use ($term) {
            $q->whereNull('academic_term_id');
            if ($term) {
                $q->orWhere('academic_term_id', $term->id);
            }
        });

        if ($forReview) {
            $query->where('review_closes_at', '>=', $now);
        } else {
            $query->where('entry_closes_at', '>=', $now);
        }

        return $query->get();
    }

    private function userMatchesScope(User $user, HistoricalEntryWindow $window): bool
    {
        $personnel = $user->personnel;

        if (! $personnel) {
            return false;
        }

        return match ($window->scope_type) {
            HistoricalEntryWindow::SCOPE_ALL => true,
            HistoricalEntryWindow::SCOPE_PERSONNEL => $window->personnel()
                ->where('personnel_id', $personnel->id)
                ->exists(),
            HistoricalEntryWindow::SCOPE_UNITS => $this->personnelInScopedUnits($personnel, $window),
            default => false,
        };
    }

    private function personnelInScopedUnits($personnel, HistoricalEntryWindow $window): bool
    {
        $unitIds = $window->units()->pluck('organizational_unit_id');

        if ($unitIds->isEmpty()) {
            return false;
        }

        return $personnel->unitAssignments()
            ->current()
            ->whereIn('organizational_unit_id', $unitIds)
            ->exists();
    }

    private function authorizeManage(): void
    {
        if (! Gate::allows('historical-entry-windows.manage')) {
            throw new InvalidArgumentException('You do not have permission to manage historical entry windows.');
        }
    }
}
