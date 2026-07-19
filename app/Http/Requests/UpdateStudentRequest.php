<?php

namespace App\Http\Requests;

use App\Models\ClassGroup;
use App\Models\Student;
use App\Models\StudentEnrollment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateStudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('students.manage');
    }

    public function rules(): array
    {
        /** @var Student $student */
        $student = $this->route('student');

        return [
            'student_code' => ['required', 'string', 'max:50', Rule::unique('students', 'student_code')->ignore($student->id)],
            'prefix' => ['required', 'string', 'max:50'],
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'status' => ['required', Rule::in(Student::ALLOWED_STATUSES)],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'grade_level' => ['required', 'integer', 'min:'.ClassGroup::MIN_GRADE_LEVEL, 'max:'.ClassGroup::MAX_GRADE_LEVEL],
            'room_number' => ['required', 'integer', 'min:'.ClassGroup::MIN_ROOM_NUMBER, 'max:'.ClassGroup::MAX_ROOM_NUMBER],
            'student_number' => ['nullable', 'integer', 'min:1'],
            'enrollment_status' => ['required', Rule::in(StudentEnrollment::ALLOWED_STATUSES)],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            /** @var Student $student */
            $student = $this->route('student');
            $academicYearId = $this->input('academic_year_id');
            $gradeLevel = $this->input('grade_level');
            $roomNumber = $this->input('room_number');

            if ($academicYearId) {
                $enrollmentExists = StudentEnrollment::where('student_id', $student->id)
                    ->where('academic_year_id', $academicYearId)
                    ->exists();

                if (! $enrollmentExists) {
                    $validator->errors()->add('academic_year_id', 'ไม่พบข้อมูลการลงทะเบียนของนักเรียนคนนี้ในปีการศึกษาที่เลือก');
                }
            }

            if (! $gradeLevel || ! $roomNumber || ! $academicYearId) {
                return;
            }

            $classGroup = ClassGroup::forYear($academicYearId)
                ->where('grade_level', $gradeLevel)
                ->where('room_number', $roomNumber)
                ->first();

            if (! $classGroup) {
                $validator->errors()->add('room_number', 'ไม่พบห้องเรียนนี้ในปีการศึกษาที่เลือก');
            }
        });
    }
}
