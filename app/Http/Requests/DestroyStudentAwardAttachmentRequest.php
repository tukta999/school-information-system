<?php

namespace App\Http\Requests;

use App\Models\Award;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DestroyStudentAwardAttachmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $award = $this->route('award');
        $user = $this->user();

        if (! ($award instanceof Award) || ! $user) {
            return false;
        }

        $canManage = $user->can('awards.students.manage-all')
            || ($award->created_by === $user->id && $user->can('awards.students.manage-own'));
        $requiresOverride = $award->academicYear?->isClosed() ?? false;

        return $canManage
            && (! $requiresOverride || $user->can('academic-years.attachments.override'));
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
