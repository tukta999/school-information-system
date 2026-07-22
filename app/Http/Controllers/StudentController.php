<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStudentRequest;
use App\Http\Requests\UpdateStudentRequest;
use App\Models\AcademicYear;
use App\Models\ClassGroup;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Services\AcademicCalendarService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StudentController extends Controller
{
    public function __construct(
        private AcademicCalendarService $academicCalendarService,
    ) {}

    public function index(Request $request)
    {
        $this->authorize('students.view');

        $academicYears = AcademicYear::validYear()->orderByDesc('year_be')->get();
        $currentYearId = $this->academicCalendarService->getCurrentYear()?->id;
        $defaultYearId = $academicYears->contains('id', $currentYearId)
            ? $currentYearId
            : $academicYears->first()?->id;
        $requestedYearId = (int) $request->input('academic_year_id', $defaultYearId);
        $selectedYearId = $academicYears->contains('id', $requestedYearId)
            ? $requestedYearId
            : (int) $defaultYearId;

        $query = StudentEnrollment::query()
            ->with(['student', 'classGroup'])
            ->forYear($selectedYearId);

        if ($search = $request->input('q')) {
            $query->where(function ($q) use ($search) {
                $q->where('prefix_snapshot', 'like', "%{$search}%")
                    ->orWhere('first_name_snapshot', 'like', "%{$search}%")
                    ->orWhere('last_name_snapshot', 'like', "%{$search}%")
                    ->orWhereHas('student', function ($sq) use ($search) {
                        $sq->where('student_code', 'like', "%{$search}%")
                            ->orWhere('first_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('class_code')) {
            $parsedClassCode = ClassGroup::parseClassCode($request->input('class_code'));

            if ($parsedClassCode) {
                $query->whereHas('classGroup', fn ($q) => $q
                    ->where('grade_level', $parsedClassCode['grade_level'])
                    ->where('room_number', $parsedClassCode['room_number']));
            } else {
                $query->whereRaw('1 = 0');
            }
        } elseif ($request->filled('grade_level')) {
            $query->whereHas('classGroup', fn ($q) => $q->where('grade_level', $request->input('grade_level')));
        }

        if ($request->filled('room_number')) {
            $query->whereHas('classGroup', fn ($q) => $q->where('room_number', $request->input('room_number')));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if (in_array($request->input('gender'), Student::SELECTABLE_GENDERS, true)) {
            $query->where('gender_snapshot', $request->input('gender'));
        }

        $sort = $request->input('sort', 'student_number');
        $direction = $request->input('direction', 'asc') === 'desc' ? 'desc' : 'asc';

        if ($sort === 'student_code') {
            $query->join('students', 'students.id', '=', 'student_enrollments.student_id')
                ->orderBy('students.student_code', $direction)
                ->select('student_enrollments.*');
        } elseif ($sort === 'name') {
            $query->orderBy('first_name_snapshot', $direction)
                ->orderBy('last_name_snapshot', $direction);
        } else {
            $query->orderBy('student_number', $direction);
        }

        $enrollments = $query->paginate(20)->withQueryString();

        $selectedYear = $academicYears->firstWhere('id', $selectedYearId);
        $invalidStudentCodes = collect();

        if ($request->user()->can('academic-years.manage')) {
            $invalidStudentCodes = Student::query()
                ->select(['id', 'student_code'])
                ->orderBy('student_code')
                ->get()
                ->filter(fn (Student $student) => ! preg_match('/^\d{5}$/', $student->student_code))
                ->values();
        }

        return view('students.index', [
            'enrollments' => $enrollments,
            'academicYears' => $academicYears,
            'selectedYear' => $selectedYear,
            'filters' => $request->only(['q', 'class_code', 'grade_level', 'room_number', 'gender', 'status', 'sort', 'direction']),
            'invalidStudentCodes' => $invalidStudentCodes,
        ]);
    }

    public function export(Request $request)
    {
        $this->authorize('students.export');

        $academicYearId = (int) $request->input('academic_year_id');
        AcademicYear::validYear()->findOrFail($academicYearId);

        $query = StudentEnrollment::query()
            ->with(['student', 'classGroup'])
            ->forYear($academicYearId);

        if ($search = $request->input('q')) {
            $query->where(function ($q) use ($search) {
                $q->where('prefix_snapshot', 'like', "%{$search}%")
                    ->orWhere('first_name_snapshot', 'like', "%{$search}%")
                    ->orWhere('last_name_snapshot', 'like', "%{$search}%")
                    ->orWhereHas('student', function ($sq) use ($search) {
                        $sq->where('student_code', 'like', "%{$search}%")
                            ->orWhere('first_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('class_code')) {
            $parsedClassCode = ClassGroup::parseClassCode($request->input('class_code'));

            if ($parsedClassCode) {
                $query->whereHas('classGroup', fn ($q) => $q
                    ->where('grade_level', $parsedClassCode['grade_level'])
                    ->where('room_number', $parsedClassCode['room_number']));
            } else {
                $query->whereRaw('1 = 0');
            }
        } elseif ($request->filled('grade_level')) {
            $query->whereHas('classGroup', fn ($q) => $q->where('grade_level', $request->input('grade_level')));
        }

        if ($request->filled('room_number')) {
            $query->whereHas('classGroup', fn ($q) => $q->where('room_number', $request->input('room_number')));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if (in_array($request->input('gender'), Student::SELECTABLE_GENDERS, true)) {
            $query->where('gender_snapshot', $request->input('gender'));
        }

        $enrollments = $query->orderBy('student_number')->get();

        return response()->streamDownload(function () use ($enrollments) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['student_code', 'prefix', 'gender', 'first_name', 'last_name', 'grade_level', 'room_number', 'student_number', 'status']);

            foreach ($enrollments as $enrollment) {
                fputcsv($handle, [
                    $enrollment->student->student_code,
                    $enrollment->prefix_snapshot,
                    $enrollment->gender_snapshot,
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

    public function create(Request $request)
    {
        $this->authorize('students.manage');

        $academicYears = AcademicYear::validYear()->orderByDesc('year_be')->get();
        $writableYearIds = $academicYears
            ->filter(fn (AcademicYear $year) => $this->academicCalendarService->canEnterHistoricalData(
                $request->user(),
                $year->id,
                null,
                'students',
            ))
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $oldYearId = (int) old('academic_year_id');
        $currentYearId = $this->academicCalendarService->getCurrentYear()?->id;
        $selectedYearId = in_array($oldYearId, $writableYearIds, true)
            ? $oldYearId
            : (in_array($currentYearId, $writableYearIds, true) ? $currentYearId : ($writableYearIds[0] ?? null));

        return view('students.create', [
            'academicYears' => $academicYears,
            'writableYearIds' => $writableYearIds,
            'selectedYearId' => $selectedYearId,
            'initialClassGroups' => $selectedYearId ? ClassGroup::forYear($selectedYearId)->active()->orderBy('grade_level')->orderBy('room_number')->get() : collect(),
        ]);
    }

    public function store(StoreStudentRequest $request)
    {
        $year = AcademicYear::validYear()->findOrFail($request->input('academic_year_id'));
        $this->assertCanEnter($request->user(), $year);

        try {
            DB::transaction(function () use ($request, $year) {
                $student = Student::create([
                    'student_code' => $request->input('student_code'),
                    'prefix' => $request->input('prefix'),
                    'gender' => $request->input('gender'),
                    'first_name' => $request->input('first_name'),
                    'last_name' => $request->input('last_name'),
                    'status' => $request->input('status'),
                ]);

                $classGroup = ClassGroup::where('id', $request->input('class_group_id'))
                    ->where('academic_year_id', $year->id)
                    ->active()
                    ->firstOrFail();

                StudentEnrollment::create([
                    'student_id' => $student->id,
                    'academic_year_id' => $year->id,
                    'class_group_id' => $classGroup->id,
                    'student_number' => $request->input('student_number'),
                    'status' => $request->input('enrollment_status'),
                    'prefix_snapshot' => $student->prefix,
                    'gender_snapshot' => $student->gender,
                    'first_name_snapshot' => $student->first_name,
                    'last_name_snapshot' => $student->last_name,
                ]);
            });
        } catch (QueryException $exception) {
            $this->rethrowConstraintViolation($request, null, $exception);
        }

        return redirect()
            ->route('students.index', ['academic_year_id' => $year->id])
            ->with('success', 'เพิ่มนักเรียนสำเร็จ');
    }

    public function show(Request $request, Student $student)
    {
        $this->authorize('students.view');

        $enrollments = $student->enrollments()
            ->with(['academicYear', 'classGroup'])
            ->join('academic_years', 'academic_years.id', '=', 'student_enrollments.academic_year_id')
            ->orderByDesc('academic_years.year_be')
            ->select('student_enrollments.*')
            ->get();

        $enrolledYearIds = $enrollments->pluck('academic_year_id')->all();
        $availableYears = AcademicYear::validYear()
            ->whereNotIn('id', $enrolledYearIds)
            ->orderByDesc('year_be')
            ->get()
            ->filter(fn (AcademicYear $year) => $this->academicCalendarService->canEnterHistoricalData(
                $request->user(),
                $year->id,
                null,
                'students',
            ));

        $oldEnrollmentYearId = (int) old('academic_year_id');
        $selectedEnrollmentYearId = $availableYears->contains('id', $oldEnrollmentYearId)
            ? $oldEnrollmentYearId
            : $availableYears->first()?->id;
        $initialEnrollmentClassGroups = $selectedEnrollmentYearId
            ? ClassGroup::forYear($selectedEnrollmentYearId)
                ->active()
                ->orderBy('grade_level')
                ->orderBy('room_number')
                ->get()
            : collect();

        return view('students.show', [
            'student' => $student,
            'enrollments' => $enrollments,
            'availableYears' => $availableYears,
            'selectedEnrollmentYearId' => $selectedEnrollmentYearId,
            'initialEnrollmentClassGroups' => $initialEnrollmentClassGroups,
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

        $selectedYearId = (int) old(
            'academic_year_id',
            $request->input('academic_year_id', $enrollments->first()->academic_year_id),
        );
        $currentEnrollment = $enrollments->firstWhere('academic_year_id', $selectedYearId) ?? $enrollments->first();

        $canEdit = $this->academicCalendarService->canEnterHistoricalData(
            $request->user(),
            $currentEnrollment->academic_year_id,
            null,
            'students',
        ) && $currentEnrollment->academicYear->isValidYear();

        $initialClassGroups = ClassGroup::forYear($currentEnrollment->academic_year_id)
            ->active()
            ->orderBy('grade_level')
            ->orderBy('room_number')
            ->get();

        if (! $initialClassGroups->contains('id', $currentEnrollment->class_group_id)) {
            $initialClassGroups->prepend($currentEnrollment->classGroup);
        }

        return view('students.edit', [
            'student' => $student,
            'enrollments' => $enrollments,
            'currentEnrollment' => $currentEnrollment,
            'canEdit' => $canEdit,
            'initialClassGroups' => $initialClassGroups,
        ]);
    }

    public function update(UpdateStudentRequest $request, Student $student)
    {
        $year = AcademicYear::validYear()->findOrFail($request->input('academic_year_id'));
        $this->assertCanEnter($request->user(), $year);

        try {
            DB::transaction(function () use ($request, $student, $year) {
                $studentAttributes = [
                    'student_code' => $request->input('student_code'),
                    'status' => $request->input('status'),
                ];

                if ($request->boolean('sync_master_identity')) {
                    $studentAttributes += [
                        'prefix' => $request->input('prefix_snapshot'),
                        'gender' => $request->input('gender_snapshot'),
                        'first_name' => $request->input('first_name_snapshot'),
                        'last_name' => $request->input('last_name_snapshot'),
                    ];
                }

                $student->update($studentAttributes);

                $classGroup = ClassGroup::where('id', $request->input('class_group_id'))
                    ->where('academic_year_id', $year->id)
                    ->active()
                    ->firstOrFail();

                $enrollment = StudentEnrollment::where('student_id', $student->id)
                    ->where('academic_year_id', $year->id)
                    ->firstOrFail();

                $enrollment->update([
                    'class_group_id' => $classGroup->id,
                    'student_number' => $request->input('student_number'),
                    'status' => $request->input('enrollment_status'),
                    'prefix_snapshot' => $request->input('prefix_snapshot'),
                    'gender_snapshot' => $request->input('gender_snapshot'),
                    'first_name_snapshot' => $request->input('first_name_snapshot'),
                    'last_name_snapshot' => $request->input('last_name_snapshot'),
                ]);
            });
        } catch (QueryException $exception) {
            $this->rethrowConstraintViolation($request, $student, $exception);
        }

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

    private function rethrowConstraintViolation(Request $request, ?Student $student, QueryException $exception): never
    {
        if ($request->filled('student_number')) {
            $numberConflict = StudentEnrollment::where('academic_year_id', $request->input('academic_year_id'))
                ->where('class_group_id', $request->input('class_group_id'))
                ->where('student_number', $request->input('student_number'))
                ->when($student, fn ($query) => $query->where('student_id', '!=', $student->id))
                ->exists();

            if ($numberConflict) {
                throw ValidationException::withMessages([
                    'student_number' => 'เลขที่นี้ถูกใช้ในห้องเรียนและปีการศึกษาที่เลือกแล้ว',
                ]);
            }
        }

        $studentCodeConflict = Student::where('student_code', $request->input('student_code'))
            ->when($student, fn ($query) => $query->where('id', '!=', $student->id))
            ->exists();

        if ($studentCodeConflict) {
            throw ValidationException::withMessages([
                'student_code' => 'เลขประจำตัวนักเรียนนี้มีอยู่ในระบบแล้ว',
            ]);
        }

        throw $exception;
    }
}
