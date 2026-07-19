<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RejectSchoolAwardRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('awards.school.approve');
    }

    public function rules(): array
    {
        return [
            'rejection_reason' => ['required', 'string', 'max:1000'],
        ];
    }
}
