<?php

namespace App\Http\Requests;

use App\Models\OrganizationalUnit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrganizationalUnitRequest extends FormRequest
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
        return $this->user()?->can('organizational-units.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:50', 'regex:/^[\pL\pN._-]+$/u', 'unique:organizational_units,code'],
            'unit_type' => ['required', Rule::in(OrganizationalUnit::ALLOWED_TYPES)],
            'name_th' => ['required', 'string', 'max:255'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'code' => 'รหัส',
            'unit_type' => 'ประเภท',
            'name_th' => 'ชื่อกลุ่มสาระ/งาน/ฝ่าย',
            'sort_order' => 'ลำดับ',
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
