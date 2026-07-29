<?php

namespace App\Http\Requests;

use App\Models\Award;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreStudentAwardAttachmentRequest extends FormRequest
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
        $fileRules = match ($this->input('category')) {
            'image' => ['mimes:jpg,jpeg,png,webp', 'max:5120'],
            'certificate' => ['mimes:jpg,jpeg,png,webp,pdf,doc,docx', 'max:10240'],
            'video' => ['mimes:mp4', 'max:51200'],
            default => [],
        };

        return [
            'category' => ['required', Rule::in(['image', 'certificate', 'video'])],
            'file' => ['required', 'file', ...$fileRules],
            'title' => ['nullable', 'string', 'max:255'],
            'reason' => [
                Rule::requiredIf($isClosedYear),
                'nullable',
                'string',
                'max:1000',
            ],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->hasAny(['category', 'file'])) {
                return;
            }

            $award = $this->route('award');
            $category = $this->input('category');
            $maxCount = (int) config("uploads.max_count.{$category}", 0);

            if ($award instanceof Award && $award->attachments()->where('category', $category)->count() >= $maxCount) {
                $validator->errors()->add('file', 'ไฟล์ประเภทนี้ครบจำนวนสูงสุดแล้ว กรุณาลบไฟล์เดิมก่อนเพิ่มไฟล์ใหม่');
            }
        });
    }

    public function messages(): array
    {
        return [
            'file.mimes' => 'ชนิดไฟล์ไม่ถูกต้อง กรุณาเลือกไฟล์ตามรูปแบบที่กำหนด',
            'file.max' => 'ไฟล์มีขนาดใหญ่เกินกว่าที่กำหนด',
            'reason.required' => 'กรุณาระบุเหตุผลในการเพิ่มไฟล์แนบของปีการศึกษาที่ปิดแล้ว',
            'reason.max' => 'เหตุผลต้องมีความยาวไม่เกิน 1,000 ตัวอักษร',
        ];
    }
}
