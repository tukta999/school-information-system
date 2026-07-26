<?php

namespace App\Http\Requests;

use App\Models\Award;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StudentAwardFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('awards.students.view') ?? false;
    }

    public function rules(): array
    {
        return [
            'award_level' => ['nullable', Rule::in(Award::ALLOWED_AWARD_LEVELS)],
        ];
    }

    public function messages(): array
    {
        return [
            'award_level.in' => 'ระดับรางวัลที่ใช้กรองไม่ถูกต้อง',
        ];
    }
}
