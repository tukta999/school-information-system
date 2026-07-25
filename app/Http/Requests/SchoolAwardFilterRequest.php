<?php

namespace App\Http\Requests;

use App\Models\Award;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SchoolAwardFilterRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'q' => trim((string) $this->input('q')),
        ]);
    }

    public function authorize(): bool
    {
        return $this->user()?->can('awards.school.view') ?? false;
    }

    public function rules(): array
    {
        return [
            'academic_year_id' => ['nullable', 'integer'],
            'q' => ['nullable', 'string', 'max:255'],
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
