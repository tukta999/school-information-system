<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEnrollmentRequest;
use App\Models\AcademicYear;
use App\Models\ClassGroup;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Services\AcademicCalendarService;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;

class StudentEnrollmentController extends Controller
{
    public function __construct(
        private AcademicCalendarService $academicCalendarService,
    ) {}

    public function store(StoreEnrollmentRequest $request, Student $student)
    {
        $year = AcademicYear::validYear()->findOrFail($request->input('academic_year_id'));

        abort_unless(
            $this->academicCalendarService->canEnterHistoricalData($request->user(), $year->id, null, 'students'),
            403,
            'ไม่สามารถบันทึกข้อมูลนักเรียนในปีการศึกษานี้ได้ในขณะนี้'
        );

        $classGroup = ClassGroup::where('id', $request->input('class_group_id'))
            ->where('academic_year_id', $year->id)
            ->active()
            ->firstOrFail();

        try {
            StudentEnrollment::create([
                'student_id' => $student->id,
                'academic_year_id' => $year->id,
                'class_group_id' => $classGroup->id,
                'student_number' => $request->input('student_number'),
                'status' => $request->input('status'),
                'prefix_snapshot' => $student->prefix,
                'gender_snapshot' => $student->gender,
                'first_name_snapshot' => $student->first_name,
                'last_name_snapshot' => $student->last_name,
            ]);
        } catch (QueryException $exception) {
            if (StudentEnrollment::where('student_id', $student->id)->where('academic_year_id', $year->id)->exists()) {
                throw ValidationException::withMessages([
                    'academic_year_id' => 'นักเรียนคนนี้มีข้อมูลการลงทะเบียนในปีการศึกษานี้อยู่แล้ว',
                ]);
            }

            if ($request->filled('student_number') && StudentEnrollment::where([
                'academic_year_id' => $year->id,
                'class_group_id' => $classGroup->id,
                'student_number' => $request->input('student_number'),
            ])->exists()) {
                throw ValidationException::withMessages([
                    'student_number' => 'เลขที่นี้ถูกใช้ในห้องเรียนและปีการศึกษาที่เลือกแล้ว',
                ]);
            }

            throw $exception;
        }

        return redirect()->route('students.show', $student)->with('success', 'เพิ่มปีการศึกษาใหม่ให้นักเรียนสำเร็จ');
    }
}
