<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\Personnel;
use App\Models\Position;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentEnrollment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class StudentDashboardService
{
    public function __construct(
        private AcademicCalendarService $academicCalendarService,
        private StudentReportService $studentReportService,
        private SchoolContextService $schoolContextService,
    ) {}

    /**
     * @return array{
     *     school: School|null,
     *     academicYears: Collection<int, AcademicYear>,
     *     selectedYear: AcademicYear|null,
     *     totalStudents: int,
     *     genderCounts: array<string, int>,
     *     personnelCounts: array{teachers: int, administrators: int, foreign_teachers: int},
     *     classReport: array<string, mixed>
     * }
     */
    public function summary(?int $requestedAcademicYearId = null): array
    {
        $school = $this->schoolContextService->getDefaultSchool();
        $academicYears = AcademicYear::validYear()
            ->when(
                $school,
                fn (Builder $query) => $query->where('school_id', $school->id),
                fn (Builder $query) => $query->whereRaw('1 = 0'),
            )
            ->withCount('studentEnrollments')
            ->orderByDesc('year_be')
            ->get();

        $currentYearId = $this->academicCalendarService->getCurrentYear()?->id;
        $defaultYear = $academicYears->firstWhere('id', $currentYearId)
            ?? $academicYears->first(fn (AcademicYear $year) => $year->student_enrollments_count > 0)
            ?? $academicYears->first();

        $selectedYear = $requestedAcademicYearId
            ? $academicYears->firstWhere('id', $requestedAcademicYearId)
            : null;
        $selectedYear ??= $defaultYear;

        $genderCounts = array_fill_keys(Student::SELECTABLE_GENDERS, 0);

        if ($selectedYear) {
            $counts = StudentEnrollment::query()
                ->forYear($selectedYear->id)
                ->whereIn('gender_snapshot', Student::SELECTABLE_GENDERS)
                ->select('gender_snapshot')
                ->selectRaw('COUNT(*) AS aggregate')
                ->groupBy('gender_snapshot')
                ->get();

            foreach ($counts as $count) {
                $genderCounts[$count->gender_snapshot] += (int) $count->aggregate;
            }
        }

        return [
            'school' => $school,
            'academicYears' => $academicYears,
            'selectedYear' => $selectedYear,
            'totalStudents' => array_sum($genderCounts),
            'genderCounts' => $genderCounts,
            'personnelCounts' => $this->personnelCounts($school),
            'classReport' => $selectedYear
                ? $this->studentReportService->summary($selectedYear)
                : $this->studentReportService->emptySummary(),
        ];
    }

    /** @return array{teachers: int, administrators: int, foreign_teachers: int} */
    private function personnelCounts(?School $school): array
    {
        if (! $school) {
            return [
                'teachers' => 0,
                'administrators' => 0,
                'foreign_teachers' => 0,
            ];
        }

        $currentPersonnel = Personnel::query()
            ->where('school_id', $school->id)
            ->where('status', 'active')
            ->where('employment_status', Personnel::EMPLOYMENT_STATUS_NORMAL);

        return [
            'teachers' => (clone $currentPersonnel)
                ->where('is_foreign_teacher', false)
                ->whereHas('currentPosition.position', fn (Builder $query) => $query
                    ->where('position_type', Position::TYPE_TEACHER)
                    ->where('is_management', false))
                ->count(),
            'administrators' => (clone $currentPersonnel)
                ->where('is_foreign_teacher', false)
                ->whereHas('currentPosition.position', fn (Builder $query) => $query
                    ->where('is_management', true))
                ->count(),
            'foreign_teachers' => (clone $currentPersonnel)
                ->where('is_foreign_teacher', true)
                ->count(),
        ];
    }
}
