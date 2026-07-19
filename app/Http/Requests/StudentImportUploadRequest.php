<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StudentImportUploadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('students.import');
    }

    public function rules(): array
    {
        return [
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'file' => ['required', 'file', 'mimes:xlsx,csv', 'max:10240'],
        ];
    }
}
