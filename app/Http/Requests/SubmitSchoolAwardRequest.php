<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SubmitSchoolAwardRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('awards.school.manage-own') || $this->user()->can('awards.school.manage-all');
    }

    public function rules(): array
    {
        return [];
    }
}
