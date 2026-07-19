<?php

namespace App\Http\Controllers;

use App\Http\Requests\StudentImportConfirmRequest;
use App\Http\Requests\StudentImportUploadRequest;
use App\Models\AcademicYear;
use App\Models\StudentImportBatch;
use App\Services\StudentImport\StudentImportRowValidator;
use App\Services\StudentImportService;
use Illuminate\Http\Request;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class StudentImportController extends Controller
{
    public function __construct(
        private StudentImportService $importService,
    ) {}

    public function create()
    {
        $this->authorize('students.import');

        return view('students.import.create', [
            'academicYears' => AcademicYear::validYear()->orderByDesc('year_be')->get(),
        ]);
    }

    public function store(StudentImportUploadRequest $request)
    {
        try {
            $batch = $this->importService->uploadAndValidate(
                $request->file('file'),
                (int) $request->input('academic_year_id'),
                $request->user(),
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

        $headers = [
            ...StudentImportRowValidator::REQUIRED_HEADERS,
            ...StudentImportRowValidator::OPTIONAL_HEADERS,
        ];

        if ($format === 'csv') {
            return response()->streamDownload(function () use ($headers) {
                $handle = fopen('php://output', 'w');
                fputcsv($handle, $headers);
                fclose($handle);
            }, 'student-import-template.csv', ['Content-Type' => 'text/csv']);
        }

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray($headers, null, 'A1');

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, 'student-import-template.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
