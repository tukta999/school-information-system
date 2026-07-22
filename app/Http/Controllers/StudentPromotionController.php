<?php

namespace App\Http\Controllers;

use App\Http\Requests\GenerateStudentPromotionWorkbookRequest;
use App\Models\AcademicYear;
use App\Services\AcademicCalendarService;
use App\Services\StudentPromotionWorkbookService;
use Illuminate\Http\Request;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class StudentPromotionController extends Controller
{
    public function __construct(
        private AcademicCalendarService $academicCalendarService,
        private StudentPromotionWorkbookService $workbookService,
    ) {}

    public function create(Request $request)
    {
        $this->authorize('students.promote');

        $academicYears = AcademicYear::validYear()
            ->withCount('studentEnrollments')
            ->orderByDesc('year_be')
            ->get();
        $writableTargetYearIds = $academicYears
            ->filter(fn (AcademicYear $year) => $this->academicCalendarService->canEnterHistoricalData(
                $request->user(),
                $year->id,
                null,
                'students',
                bypassScope: true,
            ))
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $defaultSourceYear = $academicYears->first(function (AcademicYear $sourceYear) use ($academicYears, $writableTargetYearIds) {
            $targetYear = $academicYears->firstWhere('year_be', $sourceYear->year_be + 1);

            return $sourceYear->student_enrollments_count > 0
                && $targetYear
                && in_array((int) $targetYear->id, $writableTargetYearIds, true);
        });
        $selectedSourceYearId = (int) old('source_academic_year_id', $defaultSourceYear?->id);
        $selectedSourceYear = $academicYears->firstWhere('id', $selectedSourceYearId);
        $defaultTargetYear = $selectedSourceYear
            ? $academicYears->firstWhere('year_be', $selectedSourceYear->year_be + 1)
            : null;

        return view('students.promotions.create', [
            'academicYears' => $academicYears,
            'writableTargetYearIds' => $writableTargetYearIds,
            'selectedSourceYearId' => $selectedSourceYearId ?: null,
            'selectedTargetYearId' => (int) old('target_academic_year_id', $defaultTargetYear?->id) ?: null,
        ]);
    }

    public function workbook(GenerateStudentPromotionWorkbookRequest $request)
    {
        $sourceYear = AcademicYear::validYear()->findOrFail($request->integer('source_academic_year_id'));
        $targetYear = AcademicYear::validYear()->findOrFail($request->integer('target_academic_year_id'));

        try {
            $spreadsheet = $this->workbookService->build($sourceYear, $targetYear, $request->user());
        } catch (InvalidArgumentException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->setPreCalculateFormulas(false);
            $writer->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, $this->workbookService->filename($sourceYear, $targetYear), [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'no-store, private',
        ]);
    }
}
