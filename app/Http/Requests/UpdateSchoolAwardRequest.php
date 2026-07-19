<?php

namespace App\Http\Requests;

class UpdateSchoolAwardRequest extends StoreSchoolAwardRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('awards.school.manage-own') || $this->user()->can('awards.school.manage-all');
    }
}
