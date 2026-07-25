<?php

namespace App\Http\Controllers;

use App\Http\Requests\CancelHistoricalEntryWindowRequest;
use App\Http\Requests\StoreHistoricalEntryWindowRequest;
use App\Models\AcademicYear;
use App\Models\HistoricalEntryWindow;
use App\Services\HistoricalEntryWindowService;
use Illuminate\Http\RedirectResponse;
use InvalidArgumentException;

class HistoricalEntryWindowController extends Controller
{
    public function __construct(
        private HistoricalEntryWindowService $historicalEntryWindowService,
    ) {}

    public function store(
        StoreHistoricalEntryWindowRequest $request,
        AcademicYear $academicYear,
    ): RedirectResponse {
        abort_unless($academicYear->isValidYear(), 404);

        $data = $request->validated();

        try {
            $this->historicalEntryWindowService->openWindow([
                'academic_year_id' => $academicYear->id,
                'academic_term_id' => null,
                'scope_type' => HistoricalEntryWindow::SCOPE_ALL,
                'opens_at' => $data['opens_at'],
                'entry_closes_at' => $data['entry_closes_at'],
                'review_closes_at' => $data['entry_closes_at'],
                'reason' => $data['reason'],
            ]);
        } catch (InvalidArgumentException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return back()->with('success', "เปิดรอบบันทึกข้อมูลย้อนหลังทั้งระบบ ปี {$academicYear->year_be} แล้ว");
    }

    public function cancel(
        CancelHistoricalEntryWindowRequest $request,
        AcademicYear $academicYear,
        HistoricalEntryWindow $historicalEntryWindow,
    ): RedirectResponse {
        abort_unless(
            $historicalEntryWindow->academic_year_id === $academicYear->id,
            404,
        );

        try {
            $this->historicalEntryWindowService->cancelWindow(
                $historicalEntryWindow,
                $request->validated('cancellation_reason'),
            );
        } catch (InvalidArgumentException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'ยกเลิกรอบบันทึกข้อมูลย้อนหลังทั้งระบบแล้ว');
    }
}
