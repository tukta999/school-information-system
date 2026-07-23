<?php

namespace App\Http\Requests;

use App\Models\AcademicRank;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateAcademicRankRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => mb_strtoupper(trim((string) $this->input('code')), 'UTF-8'),
            'name_th' => trim((string) $this->input('name_th')),
        ]);
    }

    public function authorize(): bool
    {
        return $this->user()?->can('academic-ranks.manage') ?? false;
    }

    public function rules(): array
    {
        $academicRank = $this->route('academicRank');

        return [
            'code' => [
                'required',
                'string',
                'max:50',
                'regex:/^[\pL\pN._-]+$/u',
                Rule::unique('academic_ranks', 'code')->ignore($academicRank?->id),
            ],
            'name_th' => ['required', 'string', 'max:255'],
            'rank_order' => ['required', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $academicRank = $this->route('academicRank');

            if (! $academicRank instanceof AcademicRank || ! $academicRank->hasReferences()) {
                return;
            }

            if ($this->input('code') !== $academicRank->code) {
                $validator->errors()->add('code', 'ไม่สามารถเปลี่ยนรหัสของวิทยฐานะที่มีข้อมูลอ้างอิงแล้ว');
            }
        });
    }

    public function attributes(): array
    {
        return [
            'code' => 'รหัสวิทยฐานะ',
            'name_th' => 'ชื่อวิทยฐานะ',
            'rank_order' => 'ลำดับระดับ',
            'is_active' => 'สถานะ',
        ];
    }

    public function messages(): array
    {
        return [
            'code.regex' => 'รหัสใช้ได้เฉพาะตัวอักษร ตัวเลข จุด ขีดกลาง และขีดล่าง โดยห้ามมีช่องว่าง',
        ];
    }
}
