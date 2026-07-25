<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreHistoricalEntryWindowRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('historical-entry-windows.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'opens_at' => ['required', 'date'],
            'entry_closes_at' => ['required', 'date', 'after:opens_at', 'after:now'],
            'reason' => ['required', 'string', 'min:5', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'opens_at.required' => 'กรุณาระบุวันและเวลาเปิดรอบ',
            'entry_closes_at.required' => 'กรุณาระบุวันและเวลาปิดรอบ',
            'entry_closes_at.after' => 'เวลาปิดรอบต้องอยู่หลังเวลาเปิดรอบและเป็นเวลาในอนาคต',
            'reason.required' => 'กรุณาระบุเหตุผลที่เปิดบันทึกข้อมูลย้อนหลัง',
            'reason.min' => 'เหตุผลต้องมีอย่างน้อย 5 ตัวอักษร',
            'reason.max' => 'เหตุผลต้องไม่เกิน 2,000 ตัวอักษร',
        ];
    }
}
