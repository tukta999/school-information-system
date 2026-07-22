<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\Student;
use App\Models\StudentEnrollment;
use Illuminate\Database\Eloquent\Collection;

class StudentDashboardService
{
    public function __construct(
        private AcademicCalendarService $academicCalendarService,
        private StudentReportService $studentReportService,
    ) {}

    /**
     * @return array{
     *     academicYears: Collection<int, AcademicYear>,
     *     selectedYear: AcademicYear|null,
     *     totalStudents: int,
     *     genderCounts: array<string, int>,
     *     classReport: array<string, mixed>
     * }
     */
    public function summary(?int $requestedAcademicYearId = null): array
    {
        $academicYears = AcademicYear::validYear()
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

        $genderCounts = array_fill_keys(Student::ALLOWED_GENDERS, 0);

        if ($selectedYear) {
            $counts = StudentEnrollment::query()
                ->forYear($selectedYear->id)
                ->select('gender_snapshot')
                ->selectRaw('COUNT(*) AS aggregate')
                ->groupBy('gender_snapshot')
                ->get();

            foreach ($counts as $count) {
                $gender = in_array($count->gender_snapshot, Student::ALLOWED_GENDERS, true)
                    ? $count->gender_snapshot
                    : Student::GENDER_UNSPECIFIED;
                $genderCounts[$gender] += (int) $count->aggregate;
            }
        }

        return [
            'academicYears' => $academicYears,
            'selectedYear' => $selectedYear,
            'totalStudents' => array_sum($genderCounts),
            'genderCounts' => $genderCounts,
            'classReport' => $selectedYear
                ? $this->studentReportService->summary($selectedYear)
                : $this->studentReportService->emptySummary(),
        ];
    }
}
