<?php

namespace App\Http\Requests;

use App\Services\StudentImportService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StudentImportConfirmRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('students.import');
    }

    public function rules(): array
    {
        return [
            'confirm_new_class_groups' => ['sometimes', 'boolean'],
            'name_conflict_resolutions' => ['sometimes', 'array'],
            'name_conflict_resolutions.*' => [Rule::in([
                StudentImportService::RESOLUTION_KEEP_EXISTING_MASTER,
                StudentImportService::RESOLUTION_OVERWRITE_MASTER,
            ])],
        ];
    }
}
