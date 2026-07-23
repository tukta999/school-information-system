<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class OrganizationalUnitImportUploadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('organizational-units.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:xlsx', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'file.required' => 'กรุณาเลือกไฟล์ Excel',
            'file.file' => 'ไฟล์ที่อัปโหลดไม่ถูกต้อง',
            'file.mimes' => 'รองรับเฉพาะไฟล์ .xlsx จากแม่แบบของระบบ',
            'file.max' => 'ไฟล์ต้องมีขนาดไม่เกิน 5 MB',
        ];
    }
}
