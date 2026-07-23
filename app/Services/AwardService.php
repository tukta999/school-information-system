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

    public function createSchoolAward(User $actor, array $data, array $personnelEntries = []): Award
    {
        $this->authorizeSchoolAwardManager($actor);
        $this->assertCanEnter($actor, (int) $data['academic_year_id'], self::MODULE_SCHOOL_AWARDS);

        return DB::transaction(function () use ($data, $personnelEntries, $actor) {
            $award = Award::create([
                ...$data,
                'award_type' => Award::TYPE_SCHOOL,
                'status' => Award::STATUS_APPROVED,
                'approved_at' => now(),
                'approved_by' => $actor->id,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);

            $this->syncPersonnel($award, $personnelEntries);

            return $award;
        });
    }

    public function updateSchoolAward(User $actor, Award $award, array $data, array $personnelEntries = []): Award
    {
        $this->authorizeSchoolAwardManager($actor);
        $this->assertCanEnter($actor, (int) ($data['academic_year_id'] ?? $award->academic_year_id), self::MODULE_SCHOOL_AWARDS);

        return DB::transaction(function () use ($award, $data, $personnelEntries, $actor) {
            $award->update([
                ...$data,
                'status' => Award::STATUS_APPROVED,
                'approved_at' => $award->approved_at ?? now(),
                'approved_by' => $award->approved_by ?? $actor->id,
                'updated_by' => $actor->id,
            ]);

            $this->syncPersonnel($award, $personnelEntries);

            return $award;
        });
    }

    public function deleteSchoolAward(User $actor, Award $award): void
    {
        $this->authorizeSchoolAwardManager($actor);
        $this->assertCanEnter($actor, $award->academic_year_id, self::MODULE_SCHOOL_AWARDS);

        DB::transaction(function () use ($award) {
            $award->delete();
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

    private function authorizeSchoolAwardManager(User $actor): void
    {
        if ($actor->can('awards.school.manage-all')) {
            return;
        }

        throw new InvalidArgumentException('You do not have permission to manage school awards.');
    }

    private function assertCanEnter(User $actor, int $academicYearId, string $module): void
    {
        if (! $this->academicCalendarService->canEnterHistoricalData($actor, $academicYearId, null, $module)) {
            throw new InvalidArgumentException('This award cannot be entered for the given academic year.');
        }
    }

}
