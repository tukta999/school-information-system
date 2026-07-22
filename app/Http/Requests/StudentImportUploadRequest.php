<?php

namespace App\Http\Requests;

use App\Models\AcademicYear;
use App\Models\StudentImportBatch;
use App\Services\AcademicCalendarService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StudentImportUploadRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'import_mode' => $this->input('import_mode', StudentImportBatch::MODE_UPSERT),
        ]);
    }

    public function authorize(): bool
    {
        return $this->user()->can('students.import');
    }

    public function rules(): array
    {
        return [
            'academic_year_id' => [
                'bail',
                'required',
                'integer',
                Rule::exists('academic_years', 'id')->where(fn ($query) => $query
                    ->where('year_be', '>=', AcademicYear::MIN_VALID_YEAR_BE)
                    ->where('year_be', '<=', AcademicYear::maxValidYearBe())),
            ],
            'import_mode' => ['required', Rule::in(StudentImportBatch::ALLOWED_IMPORT_MODES)],
            'file' => ['required', 'file', 'mimes:xlsx,csv', 'max:10240'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->has('academic_year_id')) {
                return;
            }

            $year = AcademicYear::validYear()->find($this->input('academic_year_id'));

            if ($year && ! app(AcademicCalendarService::class)->canEnterHistoricalData(
                $this->user(),
                $year->id,
                null,
                'students',
                bypassScope: true,
            )) {
                $validator->errors()->add('academic_year_id', 'ปีการศึกษานี้ปิดรับข้อมูลและไม่มีรอบกรอกข้อมูลย้อนหลังที่ใช้งานได้');
            }
        });
    }

    public function messages(): array
    {
        return [
            'academic_year_id.required' => 'กรุณาเลือกปีการศึกษา',
            'academic_year_id.exists' => 'เลือกปีการศึกษาได้ตั้งแต่ พ.ศ. '.AcademicYear::MIN_VALID_YEAR_BE.' ถึง '.AcademicYear::maxValidYearBe().' เท่านั้น',
            'import_mode.required' => 'กรุณาเลือกวิธีนำเข้าข้อมูล',
            'import_mode.in' => 'วิธีนำเข้าข้อมูลไม่ถูกต้อง',
            'file.required' => 'กรุณาเลือกไฟล์นักเรียน',
            'file.file' => 'ไฟล์ที่อัปโหลดไม่ถูกต้อง',
            'file.mimes' => 'รองรับเฉพาะไฟล์ .xlsx และ .csv',
            'file.max' => 'ไฟล์ต้องมีขนาดไม่เกิน 10 MB',
        ];
    }
}
