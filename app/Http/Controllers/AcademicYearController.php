<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateAcademicYearRequest;
use App\Models\AcademicYear;
use App\Models\HistoricalEntryWindow;
use App\Services\AcademicCalendarService;
use App\Services\AcademicYearManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class AcademicYearController extends Controller
{
    public function __construct(
        private AcademicCalendarService $academicCalendarService,
        private AcademicYearManagementService $academicYearManagementService,
    ) {}

    public function index(Request $request)
    {
        $this->authorize('academic-years.manage');

        $academicYears = AcademicYear::query()
            ->validYear()
            ->withCount(['classGroups', 'studentEnrollments'])
            ->orderByDesc('year_be')
            ->get();

        return view('settings.academic-years.index', [
            'academicYears' => $academicYears,
            'currentYear' => $this->academicCalendarService->getCurrentYear(),
        ]);
    }

    public function show(Request $request, AcademicYear $academicYear)
    {
        $this->authorize('academic-years.manage');
        abort_unless($academicYear->isValidYear(), 404);

        $academicYear->loadCount(['classGroups', 'studentEnrollments']);

        $historicalWindows = $academicYear->historicalEntryWindows()
            ->with(['createdByUser', 'cancelledByUser'])
            ->orderByDesc('opens_at')
            ->get();

        $blockingHistoricalWindow = $historicalWindows->first(fn (HistoricalEntryWindow $window) => in_array(
            $window->status(),
            [
                HistoricalEntryWindow::STATUS_SCHEDULED,
                HistoricalEntryWindow::STATUS_ACTIVE,
                HistoricalEntryWindow::STATUS_ENTRY_CLOSED,
            ],
            true,
        ));

        return view('settings.academic-years.show', [
            'academicYear' => $academicYear,
            'currentYear' => $this->academicCalendarService->getCurrentYear(),
            'otherOpenYear' => AcademicYear::query()->open()->whereKeyNot($academicYear->id)->first(),
            'historicalWindows' => $historicalWindows,
            'blockingHistoricalWindow' => $blockingHistoricalWindow,
            'windowStatusLabels' => [
                HistoricalEntryWindow::STATUS_SCHEDULED => 'รอเปิด',
                HistoricalEntryWindow::STATUS_ACTIVE => 'กำลังเปิดรับข้อมูล',
                HistoricalEntryWindow::STATUS_ENTRY_CLOSED => 'ปิดรับข้อมูลแล้ว',
                HistoricalEntryWindow::STATUS_COMPLETED => 'สิ้นสุดแล้ว',
                HistoricalEntryWindow::STATUS_CANCELLED => 'ยกเลิกแล้ว',
            ],
        ]);
    }

    public function update(UpdateAcademicYearRequest $request, AcademicYear $academicYear): RedirectResponse
    {
        try {
            $this->academicYearManagementService->updateDetails(
                $academicYear,
                $request->validated(),
                $request->user(),
            );
        } catch (InvalidArgumentException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return back()->with('success', "บันทึกข้อมูลปีการศึกษา {$academicYear->year_be} แล้ว");
    }

    public function open(Request $request, AcademicYear $academicYear): RedirectResponse
    {
        $this->authorize('academic-years.manage');

        try {
            $this->academicYearManagementService->openYear($academicYear, $request->user());
        } catch (InvalidArgumentException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', "เปิดปีการศึกษา {$academicYear->year_be} และตั้งเป็นปีปัจจุบันแล้ว");
    }

    public function close(Request $request, AcademicYear $academicYear): RedirectResponse
    {
        $this->authorize('academic-years.manage');

        try {
            $this->academicYearManagementService->closeYear($academicYear, $request->user());
        } catch (InvalidArgumentException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', "ปิดปีการศึกษา {$academicYear->year_be} แล้ว");
    }

    public function setCurrent(Request $request, AcademicYear $academicYear): RedirectResponse
    {
        $this->authorize('academic-years.manage');

        try {
            $this->academicYearManagementService->setCurrentYear($academicYear, $request->user());
        } catch (InvalidArgumentException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', "ตั้งปีการศึกษา {$academicYear->year_be} เป็นปีปัจจุบันแล้ว");
    }
}
