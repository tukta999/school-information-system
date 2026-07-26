<?php

namespace App\Http\Requests;

use App\Models\AcademicRank;
use App\Models\EmploymentType;
use App\Models\OrganizationalUnit;
use App\Models\Personnel;
use App\Models\Position;
use App\Rules\ValidThaiCitizenId;
use App\Services\SchoolContextService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StorePersonnelRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $staffCode = mb_strtoupper(trim((string) $this->input('staff_code')), 'UTF-8');
        $positionNumber = $this->input('position_number');
        $useStaffCodeAsPositionNumber = $this->boolean('use_staff_code_as_position_number');

        $this->merge([
            'staff_code' => $staffCode,
            'prefix' => trim((string) $this->input('prefix')),
            'first_name_th' => trim((string) $this->input('first_name_th')),
            'last_name_th' => trim((string) $this->input('last_name_th')),
            'first_name_en' => $this->input('first_name_en') !== null ? trim((string) $this->input('first_name_en')) : null,
            'last_name_en' => $this->input('last_name_en') !== null ? trim((string) $this->input('last_name_en')) : null,
            'phone' => $this->input('phone') !== null ? trim((string) $this->input('phone')) : null,
            'official_email' => $this->input('official_email') !== null ? mb_strtolower(trim((string) $this->input('official_email')), 'UTF-8') : null,
            'citizen_id' => $this->input('citizen_id') !== null ? preg_replace('/[\s\-]/', '', (string) $this->input('citizen_id')) : null,
            'position_number' => $useStaffCodeAsPositionNumber
                ? $staffCode
                : ($positionNumber !== null ? trim((string) $positionNumber) : null),
            'use_staff_code_as_position_number' => $useStaffCodeAsPositionNumber,
            'employment_status' => $this->input(
                'employment_status',
                Personnel::EMPLOYMENT_STATUS_NORMAL,
            ),
            'is_foreign_teacher' => $this->input('is_foreign_teacher', false),
        ]);
    }

    public function authorize(): bool
    {
        return $this->user()?->can('personnel.manage') ?? false;
    }

    public function rules(): array
    {
        $schoolId = app(SchoolContextService::class)->getDefaultSchool()?->id ?? 0;

        return [
            'user_id' => ['nullable', 'integer', 'exists:users,id', 'unique:personnel,user_id'],
            'employment_type_id' => [
                'nullable',
                'integer',
                Rule::exists(EmploymentType::class, 'id')->where('is_active', true),
            ],
            'staff_code' => ['required', 'string', 'max:50', 'regex:/^[\pL\pN._-]+$/u', 'unique:personnel,staff_code'],
            'prefix' => ['required', 'string', 'max:50'],
            'first_name_th' => ['required', 'string', 'max:255'],
            'last_name_th' => ['required', 'string', 'max:255'],
            'first_name_en' => ['nullable', 'string', 'max:255'],
            'last_name_en' => ['nullable', 'string', 'max:255'],
            'citizen_id' => [
                'nullable',
                Rule::prohibitedIf(fn () => ! ($this->user()?->hasRole('super_admin') ?? false)),
                'string',
                'regex:/^\d{13}$/',
                new ValidThaiCitizenId,
            ],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'gender' => ['required', 'string', Rule::in(Personnel::GENDERS)],
            'phone' => ['nullable', 'string', 'max:20'],
            'official_email' => ['nullable', 'email', 'max:255', 'unique:personnel,official_email'],
            'government_service_start_date' => ['nullable', 'required_with:government_service_end_date', 'date', 'before_or_equal:today'],
            'government_service_end_date' => [
                'nullable',
                'date',
                'before_or_equal:today',
                'after_or_equal:government_service_start_date',
            ],
            'school_start_date' => ['nullable', 'date', 'before_or_equal:today'],
            'status' => ['required', 'string', 'in:active,inactive'],
            'employment_status' => ['required', 'string', Rule::in(Personnel::EMPLOYMENT_STATUSES)],
            'is_foreign_teacher' => ['required', 'boolean'],
            'position_id' => [
                'nullable',
                'integer',
                Rule::exists(Position::class, 'id')->where('is_active', true),
            ],
            'position_number' => ['nullable', 'string', 'max:255'],
            'use_staff_code_as_position_number' => ['boolean'],
            'organizational_unit_id' => [
                'nullable',
                'integer',
                Rule::exists(OrganizationalUnit::class, 'id')
                    ->where(fn ($query) => $query->where('school_id', $schoolId)->where('is_active', true)),
            ],
            'academic_rank_id' => [
                'nullable',
                'integer',
                Rule::exists(AcademicRank::class, 'id')->where('is_active', true),
            ],
            'rank_effective_date' => ['nullable', 'required_with:academic_rank_id', 'date', 'before_or_equal:today'],
            'profile_photo' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
                'dimensions:max_width=4000,max_height=4000',
            ],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $citizenId = $this->input('citizen_id');

            if ($citizenId && ! $validator->errors()->has('citizen_id')) {
                $hash = hash_hmac('sha256', $citizenId, config('app.key'));

                if (Personnel::where('citizen_id_hash', $hash)->exists()) {
                    $validator->errors()->add('citizen_id', 'เลขประจำตัวประชาชนนี้ถูกใช้งานแล้วในระบบ');
                }
            }

            $this->validateEmploymentDates($validator);
        });
    }

    public function attributes(): array
    {
        return [
            'user_id' => 'บัญชีผู้ใช้',
            'employment_type_id' => 'ประเภทการจ้างงาน',
            'staff_code' => 'รหัสบุคลากร',
            'prefix' => 'คำนำหน้า',
            'first_name_th' => 'ชื่อ',
            'last_name_th' => 'นามสกุล',
            'first_name_en' => 'ชื่อภาษาอังกฤษ',
            'last_name_en' => 'นามสกุลภาษาอังกฤษ',
            'citizen_id' => 'เลขประจำตัวประชาชน',
            'birth_date' => 'วันเกิด',
            'gender' => 'เพศ',
            'phone' => 'เบอร์โทรศัพท์',
            'official_email' => 'อีเมลราชการ',
            'government_service_start_date' => 'วันที่เริ่มรับราชการ',
            'government_service_end_date' => 'วันที่สิ้นสุดรับราชการ',
            'school_start_date' => 'วันที่เริ่มงานในสถานศึกษา',
            'status' => 'สถานะ',
            'employment_status' => 'สถานะบุคลากร',
            'is_foreign_teacher' => 'ครูต่างชาติ',
            'position_id' => 'ตำแหน่ง',
            'position_number' => 'เลขที่ตำแหน่ง',
            'use_staff_code_as_position_number' => 'ใช้รหัสบุคลากรเป็นเลขที่ตำแหน่ง',
            'organizational_unit_id' => 'กลุ่มสาระ/ฝ่าย/งาน',
            'academic_rank_id' => 'วิทยฐานะปัจจุบัน',
            'rank_effective_date' => 'วันที่ได้รับวิทยฐานะ',
            'profile_photo' => 'รูปประจำตัว',
        ];
    }

    public function messages(): array
    {
        return [
            'citizen_id.regex' => 'เลขประจำตัวประชาชนต้องเป็นตัวเลข 13 หลักเท่านั้น',
            'staff_code.regex' => 'รหัสบุคลากรใช้ได้เฉพาะตัวอักษร ตัวเลข จุด ขีดกลาง และขีดล่าง โดยห้ามมีช่องว่าง',
            'profile_photo.max' => 'รูปประจำตัวต้องมีขนาดไม่เกิน 5 MB',
            'profile_photo.dimensions' => 'รูปประจำตัวต้องมีขนาดไม่เกิน 4000 × 4000 พิกเซล',
        ];
    }

    private function validateEmploymentDates(Validator $validator): void
    {
        if ($validator->errors()->has('birth_date') || ! $this->filled('birth_date')) {
            return;
        }

        $birthDate = CarbonImmutable::parse($this->input('birth_date'));

        foreach ([
            'government_service_start_date' => 'วันที่เริ่มรับราชการต้องอยู่หลังวันเกิด',
            'government_service_end_date' => 'วันที่สิ้นสุดรับราชการต้องอยู่หลังวันเกิด',
            'school_start_date' => 'วันที่เริ่มงานในสถานศึกษาต้องอยู่หลังวันเกิด',
        ] as $field => $message) {
            if ($validator->errors()->has($field) || ! $this->filled($field)) {
                continue;
            }

            if (CarbonImmutable::parse($this->input($field))->lessThanOrEqualTo($birthDate)) {
                $validator->errors()->add($field, $message);
            }
        }
    }
}
