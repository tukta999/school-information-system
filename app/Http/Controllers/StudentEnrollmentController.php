<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEnrollmentRequest;
use App\Models\AcademicYear;
use App\Models\ClassGroup;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Services\AcademicCalendarService;

class StudentEnrollmentController extends Controller
{
    public function __construct(
        private AcademicCalendarService $academicCalendarService,
    ) {}

    public function store(StoreEnrollmentRequest $request, Student $student)
    {
        $year = AcademicYear::findOrFail($request->input('academic_year_id'));

        abort_unless(
            $this->academicCalendarService->canEnterHistoricalData($request->user(), $year->id, null, 'students'),
            403,
            'ไม่สามารถบันทึกข้อมูลนักเรียนในปีการศึกษานี้ได้ในขณะนี้'
        );

        $classGroup = ClassGroup::forYear($year->id)
            ->where('grade_level', $request->input('grade_level'))
            ->where('room_number', $request->input('room_number'))
            ->firstOrFail();

        StudentEnrollment::create([
            'student_id' => $student->id,
            'academic_year_id' => $year->id,
            'class_group_id' => $classGroup->id,
            'student_number' => $request->input('student_number'),
            'status' => $request->input('status'),
            'prefix_snapshot' => $student->prefix,
            'first_name_snapshot' => $student->first_name,
            'last_name_snapshot' => $student->last_name,
        ]);

        return redirect()->route('students.show', $student)->with('success', 'เพิ่มปีการศึกษาใหม่ให้นักเรียนสำเร็จ');
    }
}
