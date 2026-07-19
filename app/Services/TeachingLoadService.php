<?php

namespace App\Services;

use App\Models\Subject;
use App\Models\TeachingAssignment;
use App\Models\TeachingLoad;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class TeachingLoadService
{
    public function __construct(
        private ?AcademicCalendarService $academicCalendarService = null,
    ) {
        $this->academicCalendarService ??= app(AcademicCalendarService::class);
    }

    public function createDraft(User $actor, int $personnelId, int $academicTermId): TeachingLoad
    {
        $this->authorizeOwnerOrManageAll($actor, $personnelId, 'teaching-loads.manage-own', 'teaching-loads.manage-all');

        $term = \App\Models\AcademicTerm::find($academicTermId);

        if (! $term) {
            throw new InvalidArgumentException('The selected academic term does not exist.');
        }

        $this->assertCanEnter($actor, $term->academic_year_id, $academicTermId);

        return DB::transaction(function () use ($personnelId, $academicTermId) {
            return TeachingLoad::create([
                'personnel_id' => $personnelId,
                'academic_term_id' => $academicTermId,
                'status' => TeachingLoad::STATUS_DRAFT,
            ]);
        });
    }

    public function addAssignment(User $actor, TeachingLoad $teachingLoad, array $data): TeachingAssignment
    {
        $this->authorizeOwnerOrManageAll($actor, $teachingLoad->personnel_id, 'teaching-loads.manage-own', 'teaching-loads.manage-all');
        $this->assertEditableByOwner($teachingLoad);
        $this->assertCanEnter($actor, $teachingLoad->academicTerm->academic_year_id, $teachingLoad->academic_term_id);

        [$subjectCode, $subjectName] = $this->resolveSubjectSnapshot($data);

        return DB::transaction(function () use ($teachingLoad, $data, $subjectCode, $subjectName) {
            return TeachingAssignment::create([
                'teaching_load_id' => $teachingLoad->id,
                'subject_id' => $data['subject_id'] ?? null,
                'subject_code' => $subjectCode,
                'subject_name' => $subjectName,
                'class_group_id' => $data['class_group_id'],
                'periods_per_week' => $data['periods_per_week'],
                'minutes_per_period' => $data['minutes_per_period'],
                'notes' => $data['notes'] ?? null,
            ]);
        });
    }

    public function updateAssignment(User $actor, TeachingAssignment $assignment, array $data): TeachingAssignment
    {
        $teachingLoad = $assignment->teachingLoad;

        $this->authorizeOwnerOrManageAll($actor, $teachingLoad->personnel_id, 'teaching-loads.manage-own', 'teaching-loads.manage-all');
        $this->assertEditableByOwner($teachingLoad);
        $this->assertCanEnter($actor, $teachingLoad->academicTerm->academic_year_id, $teachingLoad->academic_term_id);

        $mergedData = [
            'subject_id' => $data['subject_id'] ?? $assignment->subject_id,
            'subject_code' => $data['subject_code'] ?? $assignment->subject_code,
            'subject_name' => $data['subject_name'] ?? $assignment->subject_name,
        ];

        [$subjectCode, $subjectName] = $this->resolveSubjectSnapshot($mergedData);

        return DB::transaction(function () use ($assignment, $data, $subjectCode, $subjectName) {
            $assignment->update([
                'subject_id' => $data['subject_id'] ?? $assignment->subject_id,
                'subject_code' => $subjectCode,
                'subject_name' => $subjectName,
                'class_group_id' => $data['class_group_id'] ?? $assignment->class_group_id,
                'periods_per_week' => $data['periods_per_week'] ?? $assignment->periods_per_week,
                'minutes_per_period' => $data['minutes_per_period'] ?? $assignment->minutes_per_period,
                'notes' => $data['notes'] ?? $assignment->notes,
            ]);

            return $assignment;
        });
    }

    public function deleteAssignment(User $actor, TeachingAssignment $assignment): void
    {
        $teachingLoad = $assignment->teachingLoad;

        $this->authorizeOwnerOrManageAll($actor, $teachingLoad->personnel_id, 'teaching-loads.manage-own', 'teaching-loads.manage-all');
        $this->assertEditableByOwner($teachingLoad);
        $this->assertCanEnter($actor, $teachingLoad->academicTerm->academic_year_id, $teachingLoad->academic_term_id);

        DB::transaction(function () use ($assignment) {
            $assignment->delete();
        });
    }

    public function submit(User $actor, TeachingLoad $teachingLoad): TeachingLoad
    {
        $this->authorizeOwnerOrManageAll($actor, $teachingLoad->personnel_id, 'teaching-loads.manage-own', 'teaching-loads.manage-all');
        $this->assertEditableByOwner($teachingLoad);
        $this->assertCanEnter($actor, $teachingLoad->academicTerm->academic_year_id, $teachingLoad->academic_term_id);

        if ($teachingLoad->teachingAssignments()->count() === 0) {
            throw new InvalidArgumentException('At least one teaching assignment is required before submitting.');
        }

        return DB::transaction(function () use ($teachingLoad, $actor) {
            $teachingLoad->update([
                'status' => TeachingLoad::STATUS_PENDING,
                'submitted_at' => now(),
                'submitted_by' => $actor->id,
                'rejection_reason' => null,
            ]);

            return $teachingLoad;
        });
    }

    public function approve(User $actor, TeachingLoad $teachingLoad): TeachingLoad
    {
        $this->authorizeReviewer($actor);
        $this->assertCanReview($actor, $teachingLoad->academicTerm->academic_year_id, $teachingLoad->academic_term_id);

        if ($teachingLoad->status !== TeachingLoad::STATUS_PENDING) {
            throw new InvalidArgumentException('Only pending teaching loads can be approved.');
        }

        return DB::transaction(function () use ($teachingLoad, $actor) {
            $teachingLoad->update([
                'status' => TeachingLoad::STATUS_APPROVED,
                'reviewed_at' => now(),
                'reviewed_by' => $actor->id,
            ]);

            return $teachingLoad;
        });
    }

    public function reject(User $actor, TeachingLoad $teachingLoad, string $reason): TeachingLoad
    {
        $this->authorizeReviewer($actor);
        $this->assertCanReview($actor, $teachingLoad->academicTerm->academic_year_id, $teachingLoad->academic_term_id);

        if (empty($reason)) {
            throw new InvalidArgumentException('A rejection reason is required.');
        }

        if ($teachingLoad->status !== TeachingLoad::STATUS_PENDING) {
            throw new InvalidArgumentException('Only pending teaching loads can be rejected.');
        }

        return DB::transaction(function () use ($teachingLoad, $actor, $reason) {
            $teachingLoad->update([
                'status' => TeachingLoad::STATUS_REJECTED,
                'reviewed_at' => now(),
                'reviewed_by' => $actor->id,
                'rejection_reason' => $reason,
            ]);

            return $teachingLoad;
        });
    }

    private function resolveSubjectSnapshot(array $data): array
    {
        if (! empty($data['subject_id'])) {
            $subject = Subject::find($data['subject_id']);

            if (! $subject) {
                throw new InvalidArgumentException('The selected subject does not exist.');
            }

            return [$subject->code, $subject->name_th];
        }

        if (empty($data['subject_code']) || empty($data['subject_name'])) {
            throw new InvalidArgumentException('subject_code and subject_name are required when no subject_id is provided.');
        }

        return [$data['subject_code'], $data['subject_name']];
    }

    private function authorizeOwnerOrManageAll(User $actor, int $personnelId, string $ownPermission, string $allPermission): void
    {
        if ($actor->can($allPermission)) {
            return;
        }

        $isOwner = $actor->personnel && $actor->personnel->id === $personnelId;

        if ($isOwner && $actor->can($ownPermission)) {
            return;
        }

        throw new InvalidArgumentException('You do not have permission to manage this teaching load.');
    }

    private function authorizeReviewer(User $actor): void
    {
        if (! $actor->can('teaching-loads.approve')) {
            throw new InvalidArgumentException('You do not have permission to review teaching loads.');
        }
    }

    private function assertEditableByOwner(TeachingLoad $teachingLoad): void
    {
        if ($teachingLoad->status === TeachingLoad::STATUS_APPROVED) {
            throw new InvalidArgumentException('An approved teaching load is read-only.');
        }

        if ($teachingLoad->status === TeachingLoad::STATUS_PENDING) {
            throw new InvalidArgumentException('A pending teaching load cannot be edited by its owner.');
        }
    }

    private function assertCanEnter(User $actor, int $academicYearId, ?int $academicTermId): void
    {
        if (! $this->academicCalendarService->canEnterHistoricalData($actor, $academicYearId, $academicTermId, 'teaching_assignments')) {
            throw new InvalidArgumentException('This teaching load cannot be entered for the given academic term.');
        }
    }

    private function assertCanReview(User $actor, int $academicYearId, ?int $academicTermId): void
    {
        if (! $this->academicCalendarService->canReviewHistoricalData($actor, $academicYearId, $academicTermId, 'teaching_assignments')) {
            throw new InvalidArgumentException('This teaching load cannot be reviewed for the given academic term.');
        }
    }
}
