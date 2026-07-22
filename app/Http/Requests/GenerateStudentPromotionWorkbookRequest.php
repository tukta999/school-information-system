<?php

namespace App\Http\Requests;

use App\Models\AcademicYear;
use App\Services\AcademicCalendarService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class GenerateStudentPromotionWorkbookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('students.promote') ?? false;
    }

    public function rules(): array
    {
        $validYear = Rule::exists('academic_years', 'id')->where(fn ($query) => $query
            ->where('year_be', '>=', AcademicYear::MIN_VALID_YEAR_BE)
            ->where('year_be', '<=', AcademicYear::maxValidYearBe()));

        return [
            'source_academic_year_id' => ['bail', 'required', 'integer', $validYear],
            'target_academic_year_id' => ['bail', 'required', 'integer', $validYear],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->hasAny(['source_academic_year_id', 'target_academic_year_id'])) {
                return;
            }

            $sourceYear = AcademicYear::validYear()->find($this->integer('source_academic_year_id'));
            $targetYear = AcademicYear::validYear()->find($this->integer('target_academic_year_id'));

            if (! $sourceYear || ! $targetYear) {
                return;
            }

            if ($targetYear->year_be !== $sourceYear->year_be + 1) {
                $validator->errors()->add(
                    'target_academic_year_id',
                    'ปีการศึกษาปลายทางต้องถัดจากปีต้นทาง 1 ปี'
                );
            }

            if ($sourceYear->school_id !== $targetYear->school_id) {
                $validator->errors()->add(
                    'target_academic_year_id',
                    'ปีการศึกษาต้นทางและปลายทางต้องเป็นของสถานศึกษาเดียวกัน'
                );
            }

            if (! app(AcademicCalendarService::class)->canEnterHistoricalData(
                $this->user(),
                $targetYear->id,
                null,
                'students',
                bypassScope: true,
            )) {
                $validator->errors()->add(
                    'target_academic_year_id',
                    'ปีการศึกษาปลายทางปิดรับข้อมูลและไม่มีรอบกรอกข้อมูลย้อนหลังที่ใช้งานได้'
                );
            }
        });
    }

    public function messages(): array
    {
        return [
            'source_academic_year_id.required' => 'กรุณาเลือกปีการศึกษาต้นทาง',
            'source_academic_year_id.exists' => 'ปีการศึกษาต้นทางไม่อยู่ในช่วงที่ระบบรองรับ',
            'target_academic_year_id.required' => 'กรุณาเลือกปีการศึกษาปลายทาง',
            'target_academic_year_id.exists' => 'ปีการศึกษาปลายทางไม่อยู่ในช่วงที่ระบบรองรับ',
        ];
    }
}
