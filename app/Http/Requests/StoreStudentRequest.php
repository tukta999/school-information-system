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

class StoreStudentRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (! $this->exists('gender')) {
            $prefix = is_scalar($this->input('prefix')) ? (string) $this->input('prefix') : null;
            $this->merge(['gender' => Student::genderFromPrefix($prefix)]);
        }
    }

    public function authorize(): bool
    {
        return $this->user()->can('students.manage');
    }

    public function rules(): array
    {
        $academicYearId = is_scalar($this->input('academic_year_id')) ? $this->input('academic_year_id') : null;
        $classGroupId = is_scalar($this->input('class_group_id')) ? $this->input('class_group_id') : null;

        return [
            'student_code' => ['bail', 'required', 'string', 'size:5', 'regex:/^\d{5}$/', Rule::unique('students', 'student_code')],
            'prefix' => ['required', 'string', 'max:50'],
            'gender' => ['required', Rule::in(Student::SELECTABLE_GENDERS)],
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'status' => ['required', Rule::in(Student::ALLOWED_STATUSES)],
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
            'enrollment_status' => ['required', Rule::in(StudentEnrollment::ALLOWED_STATUSES)],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->has('academic_year_id') || $validator->errors()->has('class_group_id')) {
                return;
            }

            $classGroupId = $this->input('class_group_id');
            $academicYearId = $this->input('academic_year_id');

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
            'student_code.required' => 'กรุณากรอกเลขประจำตัวนักเรียน',
            'student_code.size' => 'เลขประจำตัวนักเรียนต้องเป็นตัวเลข 5 หลัก',
            'student_code.regex' => 'เลขประจำตัวนักเรียนต้องเป็นตัวเลข 5 หลัก',
            'student_code.unique' => 'เลขประจำตัวนักเรียนนี้มีอยู่ในระบบแล้ว',
            'prefix.required' => 'กรุณากรอกคำนำหน้าชื่อ',
            'gender.required' => 'กรุณาเลือกเพศ',
            'gender.in' => 'เพศไม่ถูกต้อง',
            'first_name.required' => 'กรุณากรอกชื่อ',
            'last_name.required' => 'กรุณากรอกนามสกุล',
            'academic_year_id.required' => 'กรุณาเลือกปีการศึกษา',
            'academic_year_id.exists' => 'เลือกปีการศึกษาได้ตั้งแต่ พ.ศ. '.AcademicYear::MIN_VALID_YEAR_BE.' ถึง '.AcademicYear::maxValidYearBe().' เท่านั้น',
            'class_group_id.required' => 'กรุณาเลือกห้องเรียน',
            'class_group_id.exists' => 'ไม่พบห้องเรียนที่เลือก',
            'student_number.integer' => 'เลขที่ต้องเป็นจำนวนเต็ม',
            'student_number.required' => 'กรุณากรอกเลขที่',
            'student_number.min' => 'เลขที่ต้องไม่น้อยกว่า 1',
            'student_number.max' => 'เลขที่มีค่ามากเกินกว่าที่ระบบรองรับ',
            'student_number.unique' => 'เลขที่นี้ถูกใช้ในห้องเรียนและปีการศึกษาที่เลือกแล้ว',
            'status.in' => 'สถานะนักเรียนไม่ถูกต้อง',
            'enrollment_status.in' => 'สถานะการลงทะเบียนไม่ถูกต้อง',
        ];
    }
}
