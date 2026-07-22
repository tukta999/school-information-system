<?php

namespace App\Http\Controllers;

use App\Http\Requests\StudentImportConfirmRequest;
use App\Http\Requests\StudentImportUploadRequest;
use App\Models\AcademicYear;
use App\Models\StudentImportBatch;
use App\Services\AcademicCalendarService;
use App\Services\StudentImport\StudentImportRowValidator;
use App\Services\StudentImportService;
use Illuminate\Http\Request;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class StudentImportController extends Controller
{
    public function __construct(
        private StudentImportService $importService,
        private AcademicCalendarService $academicCalendarService,
    ) {}

    public function create(Request $request)
    {
        $this->authorize('students.import');

        $academicYears = AcademicYear::validYear()->orderByDesc('year_be')->get();
        $writableYearIds = $academicYears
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

        $oldYearId = (int) old('academic_year_id');
        $currentYearId = $this->academicCalendarService->getCurrentYear()?->id;
        $selectedYearId = in_array($oldYearId, $writableYearIds, true)
            ? $oldYearId
            : (in_array($currentYearId, $writableYearIds, true) ? $currentYearId : ($writableYearIds[0] ?? null));

        return view('students.import.create', [
            'academicYears' => $academicYears,
            'writableYearIds' => $writableYearIds,
            'selectedYearId' => $selectedYearId,
        ]);
    }

    public function store(StudentImportUploadRequest $request)
    {
        try {
            $batch = $this->importService->uploadAndValidate(
                $request->file('file'),
                (int) $request->input('academic_year_id'),
                $request->user(),
                $request->input('import_mode'),
            );
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        if ($batch->status === StudentImportBatch::STATUS_FAILED) {
            return redirect()
                ->route('students.import-history.show', $batch)
                ->with('error', 'ไม่สามารถอ่านไฟล์ที่อัปโหลดได้ กรุณาตรวจสอบรูปแบบไฟล์');
        }

        return redirect()->route('students.import.preview', $batch);
    }

    public function preview(StudentImportBatch $importBatch)
    {
        $this->authorize('students.import');

        if ($importBatch->status !== StudentImportBatch::STATUS_READY) {
            return redirect()
                ->route('students.import-history.show', $importBatch)
                ->with('error', 'รายการนำเข้านี้ไม่อยู่ในสถานะพร้อมตรวจสอบ');
        }

        $preview = $this->importService->preview($importBatch);

        return view('students.import.preview', [
            'batch' => $importBatch,
            'preview' => $preview,
        ]);
    }

    public function confirm(StudentImportConfirmRequest $request, StudentImportBatch $importBatch)
    {
        try {
            $this->importService->confirmImport($importBatch, $request->user(), [
                'confirm_new_class_groups' => $request->boolean('confirm_new_class_groups'),
                'name_conflict_resolutions' => $request->input('name_conflict_resolutions', []),
            ]);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('students.import-history.show', $importBatch)
            ->with('success', 'นำเข้าข้อมูลนักเรียนสำเร็จ');
    }

    public function cancel(Request $request, StudentImportBatch $importBatch)
    {
        $this->authorize('students.import');

        try {
            $this->importService->cancelBatch($importBatch);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('students.import.create')->with('success', 'ยกเลิกการนำเข้าไฟล์สำเร็จ');
    }

    public function template(string $format)
    {
        $this->authorize('students.import');

        abort_unless(in_array($format, ['xlsx', 'csv'], true), 404);

        $headers = StudentImportRowValidator::TEMPLATE_HEADERS;
        $lastColumn = Coordinate::stringFromColumnIndex(count($headers));

        if ($format === 'csv') {
            return response()->streamDownload(function () use ($headers) {
                $handle = fopen('php://output', 'w');
                fwrite($handle, "\xEF\xBB\xBF");
                fputcsv($handle, $headers);
                fclose($handle);
            }, 'student-import-template.csv', ['Content-Type' => 'text/csv']);
        }

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('นักเรียน');
        $sheet->fromArray($headers, null, 'A1');
        $sheet->freezePane('A2');
        $sheet->setAutoFilter("A1:{$lastColumn}1");
        $sheet->getStyle("A1:{$lastColumn}1")->getFont()->setBold(true);
        $sheet->getStyle('A:A')->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        $sheet->getStyle('F:F')->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        $sheet->getStyle('G:G')->getNumberFormat()->setFormatCode('0');

        foreach (['A' => 18, 'B' => 16, 'C' => 14, 'D' => 22, 'E' => 24, 'F' => 14, 'G' => 14, 'H' => 18] as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }

        $genderValidation = $sheet->getCell('C2')->getDataValidation();
        $genderValidation->setType(DataValidation::TYPE_LIST);
        $genderValidation->setErrorStyle(DataValidation::STYLE_STOP);
        $genderValidation->setAllowBlank(false);
        $genderValidation->setShowErrorMessage(true);
        $genderValidation->setFormula1('"ชาย,หญิง,ไม่ระบุ"');
        $genderValidation->setSqref('C2:C1000');

        $statusValidation = $sheet->getCell('H2')->getDataValidation();
        $statusValidation->setType(DataValidation::TYPE_LIST);
        $statusValidation->setErrorStyle(DataValidation::STYLE_STOP);
        $statusValidation->setAllowBlank(true);
        $statusValidation->setShowErrorMessage(true);
        $statusValidation->setFormula1('"enrolled,graduated,transferred,withdrawn"');
        $statusValidation->setSqref('H2:H1000');

        $sheet->getComment('A1')->getText()->createTextRun('เลขประจำตัวนักเรียนต้องเป็นตัวเลข 5 หลัก');
        $sheet->getComment('C1')->getText()->createTextRun('กรอก ชาย, หญิง หรือ ไม่ระบุ');
        $sheet->getComment('F1')->getText()->createTextRun('รหัสห้อง เช่น 101 หรือ ม.101');

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, 'student-import-template.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
