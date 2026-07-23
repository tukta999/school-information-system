<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAcademicRankRequest extends FormRequest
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
        return [
            'code' => ['required', 'string', 'max:50', 'regex:/^[\pL\pN._-]+$/u', 'unique:academic_ranks,code'],
            'name_th' => ['required', 'string', 'max:255'],
            'rank_order' => ['required', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['required', 'boolean'],
        ];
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
