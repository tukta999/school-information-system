<?php

namespace App\Http\Requests;

use App\Models\Position;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdatePositionRequest extends FormRequest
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
        return $this->user()?->can('positions.manage') ?? false;
    }

    public function rules(): array
    {
        $position = $this->route('position');

        return [
            'code' => [
                'required',
                'string',
                'max:50',
                'regex:/^[\pL\pN._-]+$/u',
                Rule::unique('positions', 'code')->ignore($position?->id),
            ],
            'name_th' => ['required', 'string', 'max:255'],
            'position_type' => ['required', Rule::in(Position::ALLOWED_TYPES)],
            'is_management' => ['required', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $position = $this->route('position');

            if (! $position instanceof Position || ! $position->hasReferences()) {
                return;
            }

            if ($this->input('code') !== $position->code) {
                $validator->errors()->add('code', 'ไม่สามารถเปลี่ยนรหัสของตำแหน่งที่มีข้อมูลอ้างอิงแล้ว');
            }

            if ($this->input('position_type') !== $position->position_type) {
                $validator->errors()->add('position_type', 'ไม่สามารถเปลี่ยนกลุ่มของตำแหน่งที่มีข้อมูลอ้างอิงแล้ว');
            }

            if ($this->boolean('is_management') !== $position->is_management) {
                $validator->errors()->add('is_management', 'ไม่สามารถเปลี่ยนประเภทตำแหน่งบริหารของรายการที่มีข้อมูลอ้างอิงแล้ว');
            }
        });
    }

    public function attributes(): array
    {
        return [
            'code' => 'รหัสตำแหน่ง',
            'name_th' => 'ชื่อตำแหน่ง',
            'position_type' => 'กลุ่มตำแหน่ง',
            'is_management' => 'ตำแหน่งบริหาร',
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
