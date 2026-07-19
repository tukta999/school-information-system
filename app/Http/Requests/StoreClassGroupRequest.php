<?php

namespace App\Http\Requests;

use App\Models\ClassGroup;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreClassGroupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('students.manage');
    }

    public function rules(): array
    {
        return [
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'grade_level' => ['required', 'integer', 'min:'.ClassGroup::MIN_GRADE_LEVEL, 'max:'.ClassGroup::MAX_GRADE_LEVEL],
            'room_number' => ['required', 'integer', 'min:'.ClassGroup::MIN_ROOM_NUMBER, 'max:'.ClassGroup::MAX_ROOM_NUMBER],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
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
        });
    }
}
