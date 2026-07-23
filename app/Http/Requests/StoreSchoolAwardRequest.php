<?php

namespace App\Http\Requests;

use App\Models\Award;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSchoolAwardRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('awards.school.manage-own') || $this->user()->can('awards.school.manage-all');
    }

    public function rules(): array
    {
        return [
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'title' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:255'],
            'competition_name' => ['nullable', 'string', 'max:255'],
            'award_level' => ['required', Rule::in(Award::ALLOWED_AWARD_LEVELS)],
            'award_level_other' => ['nullable', 'string', 'max:255', 'required_if:award_level,'.Award::LEVEL_OTHER],
            'result' => ['nullable', 'string', 'max:255'],
            'organizer' => ['nullable', 'string', 'max:255'],
            'award_date' => ['required', 'date'],
            'venue' => ['nullable', 'string', 'max:255'],
            'school_name_snapshot' => ['required', 'string', 'max:255'],
            'organizational_unit_id' => ['nullable', 'integer', 'exists:organizational_units,id'],
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'activity_id' => ['nullable', 'integer', 'exists:activities,id'],
            'official_order_id' => ['nullable', 'integer', 'exists:official_orders,id'],
            'description' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
            'personnel' => ['nullable', 'array'],
            'personnel.*.personnel_id' => ['required', 'integer', 'distinct', 'exists:personnel,id'],
            'personnel.*.duty_role' => ['nullable', 'string', 'max:255'],
            'photos' => ['nullable', 'array', 'max:10'],
            'photos.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'documents' => ['nullable', 'array', 'max:5'],
            'documents.*' => ['file', 'mimes:jpg,jpeg,png,webp,pdf,doc,docx', 'max:10240'],
            'video' => ['nullable', 'file', 'mimes:mp4', 'max:51200'],
        ];
    }
}
