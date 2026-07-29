<?php

namespace App\Http\Requests;

use App\Rules\MaxUploadSize;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSchoolRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('schools.manage') ?? false;
    }

    public function rules(): array
    {
        $schoolId = $this->route('school')?->id;

        return [
            'school_code'  => ['nullable', 'string', 'max:50', Rule::unique('schools', 'school_code')->ignore($schoolId)],
            'name_th'      => ['required', 'string', 'max:255'],
            'name_en'      => ['nullable', 'string', 'max:255'],
            'short_name'   => ['nullable', 'string', 'max:100'],
            'affiliation'  => ['nullable', 'string', 'max:255'],
            'phone'        => ['nullable', 'string', 'max:50'],
            'email'        => ['nullable', 'email', 'max:255'],
            'website'      => ['nullable', 'url', 'max:255'],
            'logo'         => ['nullable', 'file', 'mimes:jpg,jpeg,png,gif', MaxUploadSize::image()],
            'is_active'    => ['required', 'boolean'],
            'is_default'   => ['required', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'school_code'  => 'รหัสสถานศึกษา',
            'name_th'      => 'ชื่อสถานศึกษาภาษาไทย',
            'name_en'      => 'ชื่อสถานศึกษาภาษาอังกฤษ',
            'short_name'   => 'ชื่อย่อ',
            'affiliation'  => 'สังกัด',
            'phone'        => 'เบอร์โทรศัพท์',
            'email'        => 'อีเมล',
            'website'      => 'เว็บไซต์',
            'logo'         => 'โลโก้สถานศึกษา',
            'is_active'    => 'สถานะการใช้งาน',
            'is_default'   => 'กำหนดเป็นสถานศึกษาหลัก',
        ];
    }
}
