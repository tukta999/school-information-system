<?php

namespace App\Http\Requests;

use App\Models\AcademicYear;
use App\Models\Award;
use App\Models\StudentEnrollment;
use App\Rules\MaxUploadSize;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreStudentAwardRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('awards.students.manage-own') || $this->user()->can('awards.students.manage-all');
    }

    public function rules(): array
    {
        return [
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'title' => ['required', 'string', 'max:255'],
            'competition_name' => ['nullable', 'string', 'max:255'],
            'award_level' => ['required', Rule::in(Award::ALLOWED_AWARD_LEVELS)],
            'award_level_other' => ['nullable', 'string', 'max:255', 'required_if:award_level,'.Award::LEVEL_OTHER],
            'result' => ['nullable', 'string', 'max:255'],
            'organizer' => ['nullable', 'string', 'max:255'],
            'award_date' => ['required', 'date'],
            'venue' => ['nullable', 'string', 'max:255'],
            'organizational_unit_id' => ['nullable', 'integer', 'exists:organizational_units,id'],
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'activity_id' => ['nullable', 'integer', 'exists:activities,id'],
            'official_order_id' => ['nullable', 'integer', 'exists:official_orders,id'],
            'description' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
            'student_enrollment_ids' => ['required', 'array', 'min:1'],
            'student_enrollment_ids.*' => ['integer', 'distinct', 'exists:student_enrollments,id'],
            'personnel' => ['nullable', 'array'],
            'personnel.*.personnel_id' => ['required', 'integer', 'distinct', 'exists:personnel,id'],
            'personnel.*.duty_role' => ['nullable', 'string', 'max:255'],
            'photos' => ['nullable', 'array', 'max:10'],
            'photos.*' => ['file', 'mimes:jpg,jpeg,png,webp', MaxUploadSize::image()],
            'certificates' => ['nullable', 'array', 'max:10'],
            'certificates.*' => ['file', 'mimes:jpg,jpeg,png,webp,pdf,doc,docx', new MaxUploadSize],
            'video' => ['nullable', 'file', 'mimes:mp4', MaxUploadSize::video()],
            'reason' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if (! $this->input('student_enrollment_ids')) {
                return;
            }

            $academicYearId = $this->input('academic_year_id');

            if (! $academicYearId) {
                return;
            }

            $mismatched = StudentEnrollment::whereIn('id', $this->input('student_enrollment_ids'))
                ->where('academic_year_id', '!=', $academicYearId)
                ->exists();

            if ($mismatched) {
                $validator->errors()->add('student_enrollment_ids', 'นักเรียนที่เลือกต้องอยู่ในปีการศึกษาเดียวกับรางวัล');
            }
        });

        $validator->after(function (Validator $validator) {
            if ($validator->errors()->has('academic_year_id')) {
                return;
            }

            $year = AcademicYear::find($this->integer('academic_year_id'));

            if ($year?->isClosed() && $this->hasAttachmentChanges() && blank($this->input('reason'))) {
                $validator->errors()->add(
                    'reason',
                    'กรุณาระบุเหตุผลในการเพิ่มไฟล์แนบของปีการศึกษาที่ปิดแล้ว',
                );
            }
        });
    }

    public function messages(): array
    {
        return [
            'reason.max' => 'เหตุผลต้องมีความยาวไม่เกิน 1,000 ตัวอักษร',
        ];
    }

    private function hasAttachmentChanges(): bool
    {
        return $this->hasFile('photos')
            || $this->hasFile('certificates')
            || $this->hasFile('video');
    }
}
