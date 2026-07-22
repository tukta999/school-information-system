<?php

namespace App\Http\Requests;

use App\Models\AcademicYear;
use App\Models\ClassGroup;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Services\AcademicCalendarService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreEnrollmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('students.manage');
    }

    public function rules(): array
    {
        $academicYearId = is_scalar($this->input('academic_year_id')) ? $this->input('academic_year_id') : null;
        $classGroupId = is_scalar($this->input('class_group_id')) ? $this->input('class_group_id') : null;

        return [
            'academic_year_id' => [
                'bail',
                'required',
                'integer',
                Rule::exists('academic_years', 'id')->where(fn ($query) => $query
                    ->where('year_be', '>=', AcademicYear::MIN_VALID_YEAR_BE)
                    ->where('year_be', '<=', AcademicYear::maxValidYearBe())),
            ],
            'class_group_id' => ['bail', 'required', 'integer', 'exists:class_groups,id'],
            'student_number' => [
                'bail',
                'required',
                'integer',
                'min:1',
                'max:'.StudentEnrollment::MAX_STUDENT_NUMBER,
                Rule::unique('student_enrollments', 'student_number')->where(fn ($query) => $query
                    ->where('academic_year_id', $academicYearId)
                    ->where('class_group_id', $classGroupId)),
            ],
            'status' => ['required', Rule::in(StudentEnrollment::ALLOWED_STATUSES)],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->has('academic_year_id') || $validator->errors()->has('class_group_id')) {
                return;
            }

            /** @var Student $student */
            $student = $this->route('student');
            $academicYearId = $this->input('academic_year_id');
            $classGroupId = $this->input('class_group_id');

            if ($academicYearId) {
                $alreadyEnrolled = StudentEnrollment::where('student_id', $student->id)
                    ->where('academic_year_id', $academicYearId)
                    ->exists();

                if ($alreadyEnrolled) {
                    $validator->errors()->add('academic_year_id', 'นักเรียนคนนี้มีข้อมูลการลงทะเบียนในปีการศึกษานี้อยู่แล้ว');
                }
            }

            if (! $classGroupId || ! $academicYearId) {
                return;
            }

            $classGroup = ClassGroup::where('id', $classGroupId)
                ->where('academic_year_id', $academicYearId)
                ->active()
                ->first();

            if (! $classGroup) {
                $validator->errors()->add('class_group_id', 'ไม่พบห้องเรียนที่เปิดใช้งานในปีการศึกษาที่เลือก');
            }

            $year = AcademicYear::validYear()->find($academicYearId);

            if ($year && ! app(AcademicCalendarService::class)->canEnterHistoricalData(
                $this->user(),
                $year->id,
                null,
                'students',
            )) {
                $validator->errors()->add('academic_year_id', 'ปีการศึกษานี้ปิดรับข้อมูลและไม่มีรอบกรอกข้อมูลย้อนหลังที่ใช้งานได้');
            }
        });
    }

    public function messages(): array
    {
        return [
            'academic_year_id.required' => 'กรุณาเลือกปีการศึกษา',
            'academic_year_id.exists' => 'เลือกปีการศึกษาได้ตั้งแต่ พ.ศ. '.AcademicYear::MIN_VALID_YEAR_BE.' ถึง '.AcademicYear::maxValidYearBe().' เท่านั้น',
            'class_group_id.required' => 'กรุณาเลือกห้องเรียน',
            'class_group_id.exists' => 'ไม่พบห้องเรียนที่เลือก',
            'student_number.integer' => 'เลขที่ต้องเป็นจำนวนเต็ม',
            'student_number.required' => 'กรุณากรอกเลขที่',
            'student_number.min' => 'เลขที่ต้องไม่น้อยกว่า 1',
            'student_number.max' => 'เลขที่มีค่ามากเกินกว่าที่ระบบรองรับ',
            'student_number.unique' => 'เลขที่นี้ถูกใช้ในห้องเรียนและปีการศึกษาที่เลือกแล้ว',
            'status.in' => 'สถานะการลงทะเบียนไม่ถูกต้อง',
        ];
    }
}
