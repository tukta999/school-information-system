<?php

namespace App\Http\Requests;

use App\Models\AcademicYear;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateAcademicYearRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('academic-years.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'start_date' => ['nullable', 'date', 'required_with:end_date', 'before:end_date'],
            'end_date' => ['nullable', 'date', 'required_with:start_date', 'after:start_date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty() || ! $this->filled(['start_date', 'end_date'])) {
                return;
            }

            /** @var AcademicYear $academicYear */
            $academicYear = $this->route('academicYear');

            $overlap = AcademicYear::query()
                ->whereKeyNot($academicYear->id)
                ->whereNotNull('start_date')
                ->whereNotNull('end_date')
                ->whereDate('start_date', '<=', $this->input('end_date'))
                ->whereDate('end_date', '>=', $this->input('start_date'))
                ->exists();

            if ($overlap) {
                $validator->errors()->add('start_date', 'ช่วงวันที่ทับกับปีการศึกษาอื่น');
            }
        });
    }

    public function messages(): array
    {
        return [
            'start_date.required_with' => 'กรุณาระบุวันเริ่มต้นและวันสิ้นสุดพร้อมกัน',
            'start_date.before' => 'วันเริ่มต้นต้องมาก่อนวันสิ้นสุด',
            'end_date.required_with' => 'กรุณาระบุวันเริ่มต้นและวันสิ้นสุดพร้อมกัน',
            'end_date.after' => 'วันสิ้นสุดต้องอยู่หลังวันเริ่มต้น',
            'notes.max' => 'หมายเหตุต้องไม่เกิน 2,000 ตัวอักษร',
        ];
    }
}
