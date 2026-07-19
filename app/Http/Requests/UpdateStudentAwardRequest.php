<?php

namespace App\Http\Requests;

class UpdateStudentAwardRequest extends StoreStudentAwardRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('awards.students.manage-own') || $this->user()->can('awards.students.manage-all');
    }
}
