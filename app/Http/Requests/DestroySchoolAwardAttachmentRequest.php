<?php

namespace App\Http\Requests;

use App\Models\Award;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DestroySchoolAwardAttachmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $award = $this->route('award');
        $canManage = $this->user()?->can('awards.school.manage-all') ?? false;
        $requiresOverride = $award instanceof Award && $award->academicYear?->isClosed();

        return $canManage
            && (! $requiresOverride || $this->user()->can('academic-years.attachments.override'));
    }

    public function rules(): array
    {
        $award = $this->route('award');
        $isClosedYear = $award instanceof Award && $award->academicYear?->isClosed();

        return [
            'reason' => [
                Rule::requiredIf($isClosedYear),
                'nullable',
                'string',
                'max:1000',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'reason.required' => 'กรุณาระบุเหตุผลในการลบไฟล์แนบของปีการศึกษาที่ปิดแล้ว',
            'reason.max' => 'เหตุผลต้องมีความยาวไม่เกิน 1,000 ตัวอักษร',
        ];
    }
}
