<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAwardAttachmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $fileRules = match ($this->input('category')) {
            'image' => ['mimes:jpg,jpeg,png,webp', 'max:5120'],
            'document' => ['mimes:jpg,jpeg,png,webp,pdf,doc,docx', 'max:10240'],
            'video' => ['mimes:mp4', 'max:51200'],
            default => [],
        };

        return [
            'category' => ['required', Rule::in(['image', 'document', 'video'])],
            'file' => ['required', 'file', ...$fileRules],
            'title' => ['nullable', 'string', 'max:255'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
