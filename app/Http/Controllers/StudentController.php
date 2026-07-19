<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStudentRequest;
use App\Http\Requests\UpdateStudentRequest;
use App\Models\AcademicYear;
use App\Models\ClassGroup;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Services\AcademicCalendarService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StudentController extends Controller
{
    public function __construct(
        private AcademicCalendarService $academicCalendarService,
    ) {}

    public function index(Request $request)
    {
        $this->authorize('students.view');

        $academicYears = AcademicYear::validYear()->orderByDesc('year_be')->get();
        $selectedYearId = (int) $request->input('academic_year_id', optional($academicYears->first())->id);

        $query = StudentEnrollment::query()
            ->with(['student', 'classGroup'])
            ->forYear($selectedYearId);

        if ($search = $request->input('q')) {
            $query->where(function ($q) use ($search) {
                $q->whereHas('student', function ($sq) use ($search) {
                    $sq->where('student_code', 'like', "%{$search}%")
                        ->orWhere('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%");
                });
            });
        }

        if ($request->filled('grade_level')) {
            $query->whereHas('classGroup', fn ($q) => $q->where('grade_level', $request->input('grade_level')));
        }

        if ($request->filled('room_number')) {
            $query->whereHas('classGroup', fn ($q) => $q->where('room_number', $request->input('room_number')));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $sort = $request->input('sort', 'student_number');
        $direction = $request->input('direction', 'asc') === 'desc' ? 'desc' : 'asc';

        if ($sort === 'student_code') {
            $query->join('students', 'students.id', '=', 'student_enrollments.student_id')
                ->orderBy('students.student_code', $direction)
                ->select('student_enrollments.*');
        } elseif ($sort === 'name') {
            $query->join('students', 'students.id', '=', 'student_enrollments.student_id')
                ->orderBy('students.first_name', $direction)
                ->select('student_enrollments.*');
        } else {
            $query->orderBy('student_number', $direction);
        }

        $enrollments = $query->paginate(20)->withQueryString();

        $selectedYear = $academicYears->firstWhere('id', $selectedYearId);

        return view('students.index', [
            'enrollments' => $enrollments,
            'academicYears' => $academicYears,
            'selectedYear' => $selectedYear,
            'filters' => $request->only(['q', 'grade_level', 'room_number', 'status', 'sort', 'direction']),
        ]);
    }

    public function export(Request $request)
    {
        $this->authorize('students.export');

        $academicYearId = (int) $request->input('academic_year_id');

        $query = StudentEnrollment::query()
            ->with(['student', 'classGroup'])
            ->forYear($academicYearId);

        if ($search = $request->input('q')) {
            $query->whereHas('student', function ($sq) use ($search) {
                $sq->where('student_code', 'like', "%{$search}%")
                    ->orWhere('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%");
            });
        }

        if ($request->filled('grade_level')) {
            $query->whereHas('classGroup', fn ($q) => $q->where('grade_level', $request->input('grade_level')));
        }

        if ($request->filled('room_number')) {
            $query->whereHas('classGroup', fn ($q) => $q->where('room_number', $request->input('room_number')));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $enrollments = $query->orderBy('student_number')->get();

        return response()->streamDownload(function () use ($enrollments) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['student_code', 'prefix', 'first_name', 'last_name', 'grade_level', 'room_number', 'student_number', 'status']);

            foreach ($enrollments as $enrollment) {
                fputcsv($handle, [
                    $enrollment->student->student_code,
                    $enrollment->prefix_snapshot,
                    $enrollment->first_name_snapshot,
                    $enrollment->last_name_snapshot,
                    $enrollment->classGroup->grade_level,
                    $enrollment->classGroup->room_number,
                    $enrollment->student_number,
                    $enrollment->status,
                ]);
            }

            fclose($handle);
        }, 'students-'.$academicYearId.'.csv', ['Content-Type' => 'text/csv']);
    }

    public function create()
    {
        $this->authorize('students.manage');

        $academicYears = AcademicYear::validYear()->orderByDesc('year_be')->get();
        $selectedYearId = old('academic_year_id', $academicYears->first()?->id);

        return view('students.create', [
            'academicYears' => $academicYears,
            'initialClassGroups' => $selectedYearId ? ClassGroup::forYear($selectedYearId)->orderBy('grade_level')->orderBy('room_number')->get() : collect(),
        ]);
    }

    public function store(StoreStudentRequest $request)
    {
        $year = AcademicYear::findOrFail($request->input('academic_year_id'));
        $this->assertCanEnter($request->user(), $year);

        DB::transaction(function () use ($request, $year) {
            $student = Student::create([
                'student_code' => $request->input('student_code'),
                'prefix' => $request->input('prefix'),
                'first_name' => $request->input('first_name'),
                'last_name' => $request->input('last_name'),
                'status' => $request->input('status'),
            ]);

            $classGroup = ClassGroup::where('id', $request->input('class_group_id'))
                ->where('academic_year_id', $year->id)
                ->firstOrFail();

            StudentEnrollment::create([
                'student_id' => $student->id,
                'academic_year_id' => $year->id,
                'class_group_id' => $classGroup->id,
                'student_number' => $request->input('student_number'),
                'status' => $request->input('enrollment_status'),
                'prefix_snapshot' => $student->prefix,
                'first_name_snapshot' => $student->first_name,
                'last_name_snapshot' => $student->last_name,
            ]);
        });

        return redirect()->route('students.index')->with('success', 'เพิ่มนักเรียนสำเร็จ');
    }

    public function show(Student $student)
    {
        $this->authorize('students.view');

        $enrollments = $student->enrollments()
            ->with(['academicYear', 'classGroup'])
            ->join('academic_years', 'academic_years.id', '=', 'student_enrollments.academic_year_id')
            ->orderByDesc('academic_years.year_be')
            ->select('student_enrollments.*')
            ->get();

        $enrolledYearIds = $enrollments->pluck('academic_year_id')->all();
        $availableYears = AcademicYear::validYear()->whereNotIn('id', $enrolledYearIds)->orderByDesc('year_be')->get();

        return view('students.show', [
            'student' => $student,
            'enrollments' => $enrollments,
            'availableYears' => $availableYears,
        ]);
    }

    public function edit(Request $request, Student $student)
    {
        $this->authorize('students.manage');

        $enrollments = $student->enrollments()
            ->with(['academicYear', 'classGroup'])
            ->join('academic_years', 'academic_years.id', '=', 'student_enrollments.academic_year_id')
            ->orderByDesc('academic_years.year_be')
            ->select('student_enrollments.*')
            ->get();

        abort_if($enrollments->isEmpty(), 404, 'นักเรียนคนนี้ยังไม่มีข้อมูลการลงทะเบียนปีการศึกษาใด ๆ');

        $selectedYearId = (int) $request->input('academic_year_id', $enrollments->first()->academic_year_id);
        $currentEnrollment = $enrollments->firstWhere('academic_year_id', $selectedYearId) ?? $enrollments->first();

        $canEdit = $this->academicCalendarService->canEnterHistoricalData(
            $request->user(),
            $currentEnrollment->academic_year_id,
            null,
            'students',
        );

        return view('students.edit', [
            'student' => $student,
            'enrollments' => $enrollments,
            'currentEnrollment' => $currentEnrollment,
            'canEdit' => $canEdit,
        ]);
    }

    public function update(UpdateStudentRequest $request, Student $student)
    {
        $year = AcademicYear::findOrFail($request->input('academic_year_id'));
        $this->assertCanEnter($request->user(), $year);

        DB::transaction(function () use ($request, $student, $year) {
            $student->update([
                'student_code' => $request->input('student_code'),
                'prefix' => $request->input('prefix'),
                'first_name' => $request->input('first_name'),
                'last_name' => $request->input('last_name'),
                'status' => $request->input('status'),
            ]);

            $classGroup = ClassGroup::where('id', $request->input('class_group_id'))
                ->where('academic_year_id', $year->id)
                ->firstOrFail();

            $enrollment = StudentEnrollment::where('student_id', $student->id)
                ->where('academic_year_id', $year->id)
                ->firstOrFail();

            $enrollment->update([
                'class_group_id' => $classGroup->id,
                'student_number' => $request->input('student_number'),
                'status' => $request->input('enrollment_status'),
                'prefix_snapshot' => $student->prefix,
                'first_name_snapshot' => $student->first_name,
                'last_name_snapshot' => $student->last_name,
            ]);
        });

        return redirect()->route('students.show', $student)->with('success', 'บันทึกข้อมูลนักเรียนสำเร็จ');
    }

    public function toggleStatus(Request $request, Student $student)
    {
        $this->authorize('students.manage');

        $newStatus = $student->status === Student::STATUS_ACTIVE
            ? Student::STATUS_INACTIVE
            : Student::STATUS_ACTIVE;

        $student->update(['status' => $newStatus]);

        return redirect()->route('students.show', $student)->with('success', 'เปลี่ยนสถานะนักเรียนสำเร็จ');
    }

    private function assertCanEnter($user, AcademicYear $year): void
    {
        abort_unless(
            $this->academicCalendarService->canEnterHistoricalData($user, $year->id, null, 'students'),
            403,
            'ไม่สามารถบันทึกข้อมูลนักเรียนในปีการศึกษานี้ได้ในขณะนี้'
        );
    }
}
