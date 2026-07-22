<?php

namespace App\Http\Requests;

use App\Models\AcademicYear;
use App\Models\ClassGroup;
use App\Services\AcademicCalendarService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreClassGroupRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $parsed = ClassGroup::parseClassCode($this->input('class_code'));

        if ($parsed) {
            $this->merge($parsed);
        }
    }

    public function authorize(): bool
    {
        return $this->user()->can('students.manage');
    }

    public function rules(): array
    {
        return [
            'academic_year_id' => [
                'bail',
                'required',
                'integer',
                Rule::exists('academic_years', 'id')->where(fn ($query) => $query
                    ->where('year_be', '>=', AcademicYear::MIN_VALID_YEAR_BE)
                    ->where('year_be', '<=', AcademicYear::maxValidYearBe())),
            ],
            'class_code' => ['nullable', 'string', 'max:10'],
            'grade_level' => ['required_without:class_code', 'integer', 'min:'.ClassGroup::MIN_GRADE_LEVEL, 'max:'.ClassGroup::MAX_GRADE_LEVEL],
            'room_number' => ['required_without:class_code', 'integer', 'min:'.ClassGroup::MIN_ROOM_NUMBER, 'max:'.ClassGroup::MAX_ROOM_NUMBER],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($this->filled('class_code') && ! ClassGroup::parseClassCode($this->input('class_code'))) {
                $validator->errors()->add('class_code', 'รหัสห้องต้องเป็นรูปแบบ 101 หรือ ม.101');
            }

            if (
                $validator->errors()->has('academic_year_id')
                || $validator->errors()->has('grade_level')
                || $validator->errors()->has('room_number')
            ) {
                return;
            }

            $academicYearId = $this->input('academic_year_id');
            $gradeLevel = $this->input('grade_level');
            $roomNumber = $this->input('room_number');

            if (! $academicYearId || ! $gradeLevel || ! $roomNumber) {
                return;
            }

            $exists = ClassGroup::forYear($academicYearId)
                ->where('grade_level', $gradeLevel)
                ->where('room_number', $roomNumber)
                ->exists();

            if ($exists) {
                $validator->errors()->add('room_number', 'ห้องเรียนนี้มีอยู่แล้วในปีการศึกษาที่เลือก');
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
            'class_code.max' => 'รหัสห้องยาวเกินกว่าที่ระบบรองรับ',
            'grade_level.required' => 'กรุณาเลือกระดับชั้น',
            'grade_level.integer' => 'ระดับชั้นไม่ถูกต้อง',
            'grade_level.min' => 'ระดับชั้นต้องอยู่ระหว่าง ม.1 ถึง ม.6',
            'grade_level.max' => 'ระดับชั้นต้องอยู่ระหว่าง ม.1 ถึง ม.6',
            'room_number.required' => 'กรุณากรอกห้อง',
            'room_number.integer' => 'ห้องต้องเป็นจำนวนเต็ม',
            'room_number.min' => 'ห้องต้องอยู่ระหว่าง 1 ถึง 99',
            'room_number.max' => 'ห้องต้องอยู่ระหว่าง 1 ถึง 99',
        ];
    }
}
