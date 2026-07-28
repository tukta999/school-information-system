<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Permission;

class UpdateUserPermissionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('users.update') ?? false;
    }

    public function rules(): array
    {
        $validPermissions = $this->user()?->hasRole('super_admin')
            ? Permission::pluck('name')->all()
            : $this->user()?->getAllPermissions()->pluck('name')->all() ?? [];

        return [
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in($validPermissions)],
        ];
    }

    public function attributes(): array
    {
        return [
            'permissions' => 'สิทธิ์',
            'permissions.*' => 'รายการสิทธิ์',
        ];
    }
}
