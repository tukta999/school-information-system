<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Services\StudentReportService;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentReportController extends Controller
{
    public function export(Request $request, StudentReportService $reportService): StreamedResponse
    {
        $this->authorize('students.export');

        $academicYear = AcademicYear::validYear()->findOrFail($request->integer('academic_year_id'));
        $spreadsheet = $reportService->workbook($academicYear);

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->setPreCalculateFormulas(false);
            $writer->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, $reportService->filename($academicYear), [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'no-store, private',
        ]);
    }
}
