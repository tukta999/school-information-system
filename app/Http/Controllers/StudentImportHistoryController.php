<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\StudentImportBatch;
use Illuminate\Http\Request;

class StudentImportHistoryController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('students.import');

        $query = StudentImportBatch::query()->with(['academicYear', 'uploadedBy']);

        if ($request->filled('academic_year_id')) {
            $query->where('academic_year_id', $request->input('academic_year_id'));
        }

        $batches = $query->orderByDesc('created_at')->paginate(20)->withQueryString();

        return view('students.import-history.index', [
            'batches' => $batches,
            'academicYears' => AcademicYear::validYear()->orderByDesc('year_be')->get(),
            'filters' => $request->only(['academic_year_id']),
        ]);
    }

    public function show(StudentImportBatch $importBatch)
    {
        $this->authorize('students.import');

        $importBatch->load(['academicYear', 'uploadedBy']);
        $invalidRows = $importBatch->rows()->invalid()->orderBy('row_number')->get();

        return view('students.import-history.show', [
            'batch' => $importBatch,
            'invalidRows' => $invalidRows,
        ]);
    }
}
