<?php

namespace App\Services;

use App\Models\Award;
use App\Models\AwardStudentRecipient;
use App\Models\Personnel;
use App\Models\StudentEnrollment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class AwardService
{
    public const MODULE_STUDENT_AWARDS = 'student_awards';

    public const MODULE_SCHOOL_AWARDS = 'school_awards';

    public function __construct(
        private ?AcademicCalendarService $academicCalendarService = null,
    ) {
        $this->academicCalendarService ??= app(AcademicCalendarService::class);
    }

    public function createStudentAward(User $actor, array $data, array $studentEnrollmentIds, array $personnelEntries = []): Award
    {
        $this->authorizeCanCreate($actor, 'awards.students.manage-own', 'awards.students.manage-all');
        $this->assertCanEnter($actor, (int) $data['academic_year_id'], self::MODULE_STUDENT_AWARDS);

        if (empty($studentEnrollmentIds)) {
            throw new InvalidArgumentException('A student award must have at least one student recipient.');
        }

        return DB::transaction(function () use ($data, $studentEnrollmentIds, $personnelEntries, $actor) {
            $award = Award::create([
                ...$data,
                'award_type' => Award::TYPE_STUDENT,
                'status' => Award::STATUS_PUBLISHED,
                'published_at' => now(),
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);

            $this->syncStudentRecipients($award, $studentEnrollmentIds);
            $this->syncPersonnel($award, $personnelEntries);

            return $award;
        });
    }

    public function updateStudentAward(User $actor, Award $award, array $data, array $studentEnrollmentIds, array $personnelEntries = []): Award
    {
        $this->authorizeOwnerOrManageAll($actor, $award, 'awards.students.manage-own', 'awards.students.manage-all');
        $this->assertCanEnter($actor, (int) ($data['academic_year_id'] ?? $award->academic_year_id), self::MODULE_STUDENT_AWARDS);

        if (empty($studentEnrollmentIds)) {
            throw new InvalidArgumentException('A student award must have at least one student recipient.');
        }

        return DB::transaction(function () use ($award, $data, $studentEnrollmentIds, $personnelEntries, $actor) {
            $award->update([
                ...$data,
                'updated_by' => $actor->id,
            ]);

            $this->syncStudentRecipients($award, $studentEnrollmentIds);
            $this->syncPersonnel($award, $personnelEntries);

            return $award;
        });
    }

    public function deleteStudentAward(User $actor, Award $award): void
    {
        $this->authorizeOwnerOrManageAll($actor, $award, 'awards.students.manage-own', 'awards.students.manage-all');
        $this->assertCanEnter($actor, $award->academic_year_id, self::MODULE_STUDENT_AWARDS);

        DB::transaction(function () use ($award) {
            $award->delete();
        });
    }

    public function createSchoolAwardDraft(User $actor, array $data, array $personnelEntries = []): Award
    {
        $this->authorizeCanCreate($actor, 'awards.school.manage-own', 'awards.school.manage-all');
        $this->assertCanEnter($actor, (int) $data['academic_year_id'], self::MODULE_SCHOOL_AWARDS);

        return DB::transaction(function () use ($data, $personnelEntries, $actor) {
            $award = Award::create([
                ...$data,
                'award_type' => Award::TYPE_SCHOOL,
                'status' => Award::STATUS_DRAFT,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);

            $this->syncPersonnel($award, $personnelEntries);

            return $award;
        });
    }

    public function updateSchoolAward(User $actor, Award $award, array $data, array $personnelEntries = []): Award
    {
        $this->authorizeOwnerOrManageAll($actor, $award, 'awards.school.manage-own', 'awards.school.manage-all');
        $this->assertEditableByOwner($actor, $award, 'awards.school.manage-all');
        $this->assertCanEnter($actor, (int) ($data['academic_year_id'] ?? $award->academic_year_id), self::MODULE_SCHOOL_AWARDS);

        return DB::transaction(function () use ($award, $data, $personnelEntries, $actor) {
            $award->update([
                ...$data,
                'updated_by' => $actor->id,
            ]);

            $this->syncPersonnel($award, $personnelEntries);

            return $award;
        });
    }

    public function deleteSchoolAward(User $actor, Award $award): void
    {
        $this->authorizeOwnerOrManageAll($actor, $award, 'awards.school.manage-own', 'awards.school.manage-all');
        $this->assertEditableByOwner($actor, $award, 'awards.school.manage-all');
        $this->assertCanEnter($actor, $award->academic_year_id, self::MODULE_SCHOOL_AWARDS);

        DB::transaction(function () use ($award) {
            $award->delete();
        });
    }

    public function submitSchoolAward(User $actor, Award $award): Award
    {
        $this->authorizeOwnerOrManageAll($actor, $award, 'awards.school.manage-own', 'awards.school.manage-all');
        $this->assertCanEnter($actor, $award->academic_year_id, self::MODULE_SCHOOL_AWARDS);

        if (! in_array($award->status, [Award::STATUS_DRAFT, Award::STATUS_REJECTED], true)) {
            throw new InvalidArgumentException('Only a draft or rejected school award can be submitted.');
        }

        return DB::transaction(function () use ($award, $actor) {
            $award->update([
                'status' => Award::STATUS_PENDING,
                'submitted_at' => now(),
                'submitted_by' => $actor->id,
                'rejected_at' => null,
                'rejected_by' => null,
                'rejection_reason' => null,
                'updated_by' => $actor->id,
            ]);

            return $award;
        });
    }

    public function approveSchoolAward(User $actor, Award $award): Award
    {
        $this->authorizeReviewer($actor);
        $this->assertCanReview($actor, $award->academic_year_id, self::MODULE_SCHOOL_AWARDS);

        if ($award->status !== Award::STATUS_PENDING) {
            throw new InvalidArgumentException('Only a pending school award can be approved.');
        }

        return DB::transaction(function () use ($award, $actor) {
            $award->update([
                'status' => Award::STATUS_APPROVED,
                'approved_at' => now(),
                'approved_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);

            return $award;
        });
    }

    public function rejectSchoolAward(User $actor, Award $award, string $reason): Award
    {
        $this->authorizeReviewer($actor);
        $this->assertCanReview($actor, $award->academic_year_id, self::MODULE_SCHOOL_AWARDS);

        if (empty($reason)) {
            throw new InvalidArgumentException('A rejection reason is required.');
        }

        if ($award->status !== Award::STATUS_PENDING) {
            throw new InvalidArgumentException('Only a pending school award can be rejected.');
        }

        return DB::transaction(function () use ($award, $actor, $reason) {
            $award->update([
                'status' => Award::STATUS_REJECTED,
                'rejected_at' => now(),
                'rejected_by' => $actor->id,
                'rejection_reason' => $reason,
                'updated_by' => $actor->id,
            ]);

            return $award;
        });
    }

    private function syncStudentRecipients(Award $award, array $studentEnrollmentIds): void
    {
        $uniqueIds = array_values(array_unique(array_map('intval', $studentEnrollmentIds)));

        $award->studentRecipients()->whereNotIn('student_enrollment_id', $uniqueIds)->delete();

        $existingIds = $award->studentRecipients()->pluck('student_enrollment_id')->all();

        foreach ($uniqueIds as $enrollmentId) {
            if (in_array($enrollmentId, $existingIds, true)) {
                continue;
            }

            $enrollment = StudentEnrollment::with(['student', 'classGroup'])->find($enrollmentId);

            if (! $enrollment) {
                throw new InvalidArgumentException('The selected student enrollment does not exist.');
            }

            AwardStudentRecipient::create([
                'award_id' => $award->id,
                'student_enrollment_id' => $enrollment->id,
                'student_code' => $enrollment->student->student_code,
                'prefix' => $enrollment->prefix_snapshot,
                'first_name' => $enrollment->first_name_snapshot,
                'last_name' => $enrollment->last_name_snapshot,
                'class_code' => $enrollment->classGroup->class_code,
                'student_number' => $enrollment->student_number,
            ]);
        }
    }

    private function syncPersonnel(Award $award, array $personnelEntries): void
    {
        $syncData = [];

        foreach ($personnelEntries as $entry) {
            $personnelId = (int) ($entry['personnel_id'] ?? 0);
            $personnel = $personnelId ? Personnel::find($personnelId) : null;

            if (! $personnel) {
                throw new InvalidArgumentException('The selected personnel does not exist.');
            }

            $syncData[$personnel->id] = [
                'duty_role' => $entry['duty_role'] ?? null,
                'prefix' => $personnel->prefix,
                'first_name' => $personnel->first_name_th,
                'last_name' => $personnel->last_name_th,
            ];
        }

        $award->personnel()->sync($syncData);
    }

    private function authorizeCanCreate(User $actor, string $ownPermission, string $allPermission): void
    {
        if ($actor->can($allPermission) || $actor->can($ownPermission)) {
            return;
        }

        throw new InvalidArgumentException('You do not have permission to create this award.');
    }

    private function authorizeOwnerOrManageAll(User $actor, Award $award, string $ownPermission, string $allPermission): void
    {
        if ($actor->can($allPermission)) {
            return;
        }

        if ($award->created_by === $actor->id && $actor->can($ownPermission)) {
            return;
        }

        throw new InvalidArgumentException('You do not have permission to manage this award.');
    }

    private function assertEditableByOwner(User $actor, Award $award, string $allPermission): void
    {
        if ($actor->can($allPermission)) {
            return;
        }

        if (in_array($award->status, [Award::STATUS_PENDING, Award::STATUS_APPROVED], true)) {
            throw new InvalidArgumentException('A pending or approved school award is read-only for its owner.');
        }
    }

    private function authorizeReviewer(User $actor): void
    {
        if (! $actor->can('awards.school.approve')) {
            throw new InvalidArgumentException('You do not have permission to review school awards.');
        }
    }

    private function assertCanEnter(User $actor, int $academicYearId, string $module): void
    {
        if (! $this->academicCalendarService->canEnterHistoricalData($actor, $academicYearId, null, $module)) {
            throw new InvalidArgumentException('This award cannot be entered for the given academic year.');
        }
    }

    private function assertCanReview(User $actor, int $academicYearId, string $module): void
    {
        if (! $this->academicCalendarService->canReviewHistoricalData($actor, $academicYearId, null, $module)) {
            throw new InvalidArgumentException('This award cannot be reviewed for the given academic year.');
        }
    }
}
