<?php

namespace App\Services;

use App\Models\Personnel;
use App\Models\PersonnelPositionHistory;
use App\Models\PersonnelRankHistory;
use App\Models\PersonnelUnitAssignment;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PersonnelService
{
    private const PROFILE_FIELDS = [
        'user_id',
        'employment_type_id',
        'staff_code',
        'prefix',
        'first_name_th',
        'last_name_th',
        'first_name_en',
        'last_name_en',
        'citizen_id',
        'birth_date',
        'gender',
        'phone',
        'official_email',
        'government_service_start_date',
        'government_service_end_date',
        'school_start_date',
        'status',
        'employment_status',
        'is_foreign_teacher',
    ];

    public function __construct(
        private readonly FileUploadService $fileUploadService,
    ) {}

    public function create(array $data, int $schoolId): Personnel
    {
        return DB::transaction(function () use ($data, $schoolId) {
            $personnel = Personnel::create([
                ...Arr::only($data, self::PROFILE_FIELDS),
                'school_id' => $schoolId,
            ]);

            $this->recordPositionChange($personnel, $data);
            $this->recordUnitChange($personnel, $data);
            $this->recordRankChange($personnel, $data);
            $this->syncProfilePhoto($personnel, $data);

            return $personnel->fresh(['profilePhoto.file']);
        });
    }

    public function update(Personnel $personnel, array $data): Personnel
    {
        return DB::transaction(function () use ($personnel, $data) {
            $personnel->update(Arr::only($data, self::PROFILE_FIELDS));

            $this->recordPositionChange($personnel, $data);
            $this->recordUnitChange($personnel, $data);
            $this->recordRankChange($personnel, $data);
            $this->syncProfilePhoto($personnel, $data);

            return $personnel->fresh(['profilePhoto.file']);
        });
    }

    private function syncProfilePhoto(Personnel $personnel, array $data): void
    {
        $profilePhoto = $data['profile_photo'] ?? null;

        if (! $profilePhoto instanceof UploadedFile && ! ($data['remove_profile_photo'] ?? false)) {
            return;
        }

        $personnel->attachments()
            ->where('category', 'image')
            ->with('file')
            ->get()
            ->each(fn ($attachment) => $this->fileUploadService->deleteAttachment($attachment));

        if ($profilePhoto instanceof UploadedFile) {
            $this->fileUploadService->uploadFile(
                file: $profilePhoto,
                category: 'image',
                attachable: $personnel,
                title: 'รูปประจำตัวบุคลากร',
                isPublic: false,
                isCover: true,
            );
        }
    }

    private function recordPositionChange(Personnel $personnel, array $data): void
    {
        $positionId = (int) ($data['position_id'] ?? 0);

        if ($positionId === 0) {
            return;
        }

        $latest = $personnel->positionHistories()->latest('start_date')->latest('id')->first();
        $positionNumber = $data['position_number'] ?? null;

        if ($latest && (int) $latest->position_id === $positionId) {
            if (array_key_exists('position_number', $data) && $latest->position_number !== $positionNumber) {
                $latest->update(['position_number' => $positionNumber]);
            }

            return;
        }

        $effectiveDate = $this->automaticHistoryDate($personnel, $latest);

        if ($latest && $effectiveDate->isSameDay($latest->start_date)) {
            $latest->update([
                'position_id' => $positionId,
                'position_number' => $positionNumber,
            ]);

            return;
        }

        $this->closeDatedHistory($latest, $effectiveDate, 'position');

        PersonnelPositionHistory::create([
            'personnel_id' => $personnel->id,
            'position_id' => $positionId,
            'position_number' => $positionNumber,
            'start_date' => $effectiveDate->toDateString(),
        ]);
    }

    private function recordUnitChange(Personnel $personnel, array $data): void
    {
        $unitId = (int) ($data['organizational_unit_id'] ?? 0);

        if ($unitId === 0) {
            return;
        }

        $latest = $personnel->unitAssignments()
            ->where('is_primary', true)
            ->latest('start_date')
            ->latest('id')
            ->first();

        if ($latest && (int) $latest->organizational_unit_id === $unitId) {
            return;
        }

        $effectiveDate = $this->automaticHistoryDate($personnel, $latest);

        if ($latest && $effectiveDate->isSameDay($latest->start_date)) {
            $latest->update(['organizational_unit_id' => $unitId]);

            return;
        }

        $this->closeDatedHistory($latest, $effectiveDate, 'organizational unit');

        PersonnelUnitAssignment::create([
            'personnel_id' => $personnel->id,
            'organizational_unit_id' => $unitId,
            'is_primary' => true,
            'start_date' => $effectiveDate->toDateString(),
        ]);
    }

    private function recordRankChange(Personnel $personnel, array $data): void
    {
        $rankId = (int) ($data['academic_rank_id'] ?? 0);

        if ($rankId === 0) {
            return;
        }

        $latest = $personnel->rankHistories()->latest('effective_date')->latest('id')->first();

        if ($latest && (int) $latest->academic_rank_id === $rankId) {
            return;
        }

        $effectiveDate = CarbonImmutable::parse($data['rank_effective_date'])->startOfDay();

        if ($latest && $effectiveDate->lessThanOrEqualTo($latest->effective_date)) {
            throw new InvalidArgumentException('The new academic rank date must be after the latest rank history.');
        }

        PersonnelRankHistory::create([
            'personnel_id' => $personnel->id,
            'academic_rank_id' => $rankId,
            'effective_date' => $effectiveDate->toDateString(),
        ]);
    }

    private function automaticHistoryDate(Personnel $personnel, mixed $latestHistory): CarbonImmutable
    {
        if ($latestHistory) {
            return CarbonImmutable::today();
        }

        return CarbonImmutable::parse($personnel->school_start_date ?? today())->startOfDay();
    }

    private function closeDatedHistory(mixed $history, CarbonImmutable $effectiveDate, string $label): void
    {
        if (! $history) {
            return;
        }

        if ($effectiveDate->lessThanOrEqualTo($history->start_date)) {
            throw new InvalidArgumentException("The new {$label} date must be after the latest history.");
        }

        if (! $history->end_date || $history->end_date->greaterThanOrEqualTo($effectiveDate)) {
            $history->update(['end_date' => $effectiveDate->subDay()->toDateString()]);
        }
    }
}
