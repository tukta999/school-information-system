<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreStudentAwardAttachmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'category' => ['required', Rule::in(['image', 'certificate', 'video'])],
            'file' => ['required', 'file'],
            'title' => ['nullable', 'string', 'max:255'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $file = $this->file('file');
            $category = $this->input('category');

            if (! $file || $validator->errors()->has('file') || $validator->errors()->has('category')) {
                return;
            }

            // video limit for student awards: 50MB (global service allows 100MB, enforce here)
            if ($category === 'video') {
                $sizeMb = $file->getSize() / 1024 / 1024;
                if ($sizeMb > 50) {
                    $validator->errors()->add('file', 'ไฟล์วิดีโอต้องมีขนาดไม่เกิน 50 MB');
                }
            }
        });
    }
}
