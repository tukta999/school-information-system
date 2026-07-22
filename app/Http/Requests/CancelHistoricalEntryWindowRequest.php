<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CancelHistoricalEntryWindowRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('historical-entry-windows.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'cancellation_reason' => ['required', 'string', 'min:5', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'cancellation_reason.required' => 'กรุณาระบุเหตุผลที่ยกเลิกรอบ',
            'cancellation_reason.min' => 'เหตุผลต้องมีอย่างน้อย 5 ตัวอักษร',
            'cancellation_reason.max' => 'เหตุผลต้องไม่เกิน 2,000 ตัวอักษร',
        ];
    }
}
