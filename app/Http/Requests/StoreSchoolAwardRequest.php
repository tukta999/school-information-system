<?php

namespace App\Http\Requests;

use App\Models\AcademicYear;
use App\Models\Award;
use App\Rules\MaxUploadSize;
use App\Services\SchoolContextService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreSchoolAwardRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->input('award_level') !== Award::LEVEL_OTHER) {
            $this->merge(['award_level_other' => null]);
        }
    }

    public function authorize(): bool
    {
        return $this->user()->can('awards.school.manage-all');
    }

    public function rules(): array
    {
        $schoolId = app(SchoolContextService::class)->getDefaultSchool()?->id ?? 0;
        $award = $this->route('award');
        $photoRemaining = $this->remainingAttachmentCount($award, 'image');
        $documentRemaining = $this->remainingAttachmentCount($award, 'document');
        $videoRemaining = $this->remainingAttachmentCount($award, 'video');
        $removedAttachmentRules = $award instanceof Award
            ? [
                'integer',
                'distinct',
                Rule::exists('attachments', 'id')->where(fn ($query) => $query
                    ->where('attachable_type', Award::class)
                    ->where('attachable_id', $award->id)),
            ]
            : ['prohibited'];

        return [
            'academic_year_id' => [
                'bail',
                'required',
                'integer',
                Rule::exists('academic_years', 'id')->where(fn ($query) => $query
                    ->where('school_id', $schoolId)
                    ->where('year_be', '>=', AcademicYear::MIN_VALID_YEAR_BE)
                    ->where('year_be', '<=', AcademicYear::maxValidYearBe())),
            ],
            'title' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:255'],
            'competition_name' => ['nullable', 'string', 'max:255'],
            'award_level' => ['required', Rule::in(Award::ALLOWED_AWARD_LEVELS)],
            'award_level_other' => ['nullable', 'string', 'max:255', 'required_if:award_level,'.Award::LEVEL_OTHER],
            'result' => ['nullable', 'string', 'max:255'],
            'organizer' => ['nullable', 'string', 'max:255'],
            'award_date' => ['required', 'date'],
            'venue' => ['nullable', 'string', 'max:255'],
            'organizational_unit_id' => [
                'nullable',
                'integer',
                Rule::exists('organizational_units', 'id')->where('school_id', $schoolId),
            ],
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'activity_id' => ['nullable', 'integer', 'exists:activities,id'],
            'official_order_id' => ['nullable', 'integer', 'exists:official_orders,id'],
            'description' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
            'personnel' => ['nullable', 'array'],
            'personnel.*.personnel_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('personnel', 'id')->where('school_id', $schoolId),
            ],
            'personnel.*.duty_role' => ['nullable', 'string', 'max:255'],
            'photos' => ['nullable', 'array', 'max:'.$photoRemaining],
            'photos.*' => ['file', 'mimes:jpg,jpeg,png,webp', MaxUploadSize::image()],
            'documents' => ['nullable', 'array', 'max:'.$documentRemaining],
            'documents.*' => ['file', 'mimes:jpg,jpeg,png,webp,pdf,doc,docx', new MaxUploadSize],
            'video' => [
                Rule::prohibitedIf($videoRemaining === 0),
                'nullable',
                'file',
                'mimes:mp4',
                MaxUploadSize::video(),
            ],
            'removed_attachment_ids' => $award instanceof Award
                ? ['nullable', 'array', 'max:16']
                : ['prohibited'],
            'removed_attachment_ids.*' => $removedAttachmentRules,
            'reason' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->has('academic_year_id')) {
                return;
            }

            $schoolId = app(SchoolContextService::class)->getDefaultSchool()?->id;
            $year = $schoolId
                ? AcademicYear::query()
                    ->where('school_id', $schoolId)
                    ->find($this->integer('academic_year_id'))
                : null;

            if (! $year) {
                return;
            }

            if (! $validator->errors()->has('award_date')) {
                $awardDate = CarbonImmutable::parse($this->input('award_date'))->startOfDay();

                if ($year->start_date && $awardDate->lt($year->start_date->startOfDay())) {
                    $validator->errors()->add(
                        'award_date',
                        'วันที่ได้รับรางวัลต้องไม่ก่อนวันเริ่มต้นปีการศึกษา พ.ศ. '.$year->year_be,
                    );
                }

                if ($year->end_date && $awardDate->gt($year->end_date->endOfDay())) {
                    $validator->errors()->add(
                        'award_date',
                        'วันที่ได้รับรางวัลต้องไม่หลังวันสิ้นสุดปีการศึกษา พ.ศ. '.$year->year_be,
                    );
                }
            }

            if ($year->isClosed() && $this->hasAttachmentChanges() && blank($this->input('reason'))) {
                $validator->errors()->add(
                    'reason',
                    'กรุณาระบุเหตุผลในการเพิ่มหรือลบไฟล์แนบของปีการศึกษาที่ปิดแล้ว',
                );
            }
        });
    }

    public function messages(): array
    {
        return [
            'photos.max' => 'จำนวนภาพใหม่เกินพื้นที่คงเหลือของรายการนี้',
            'documents.max' => 'จำนวนเอกสารใหม่เกินพื้นที่คงเหลือของรายการนี้',
            'video.prohibited' => 'รายการนี้มีวิดีโอครบจำนวนสูงสุดแล้ว กรุณาลบวิดีโอเดิมก่อน',
            'removed_attachment_ids.max' => 'จำนวนไฟล์ที่เลือกนำออกไม่ถูกต้อง',
            'removed_attachment_ids.*.exists' => 'ไฟล์ที่เลือกนำออกไม่ได้อยู่ในรางวัลรายการนี้',
            'removed_attachment_ids.*.distinct' => 'มีไฟล์ที่เลือกนำออกซ้ำกัน',
            'reason.max' => 'เหตุผลต้องมีความยาวไม่เกิน 1,000 ตัวอักษร',
        ];
    }

    private function remainingAttachmentCount($award, string $category): int
    {
        $maximum = (int) config("uploads.max_count.{$category}", 0);

        if (! ($award instanceof Award)) {
            return $maximum;
        }

        $attachments = $award->attachments()->where('category', $category);
        $existingCount = (clone $attachments)->count();
        $removedCount = (clone $attachments)
            ->whereIn('id', $this->removedAttachmentIds())
            ->count();

        return max(0, $maximum - $existingCount + $removedCount);
    }

    private function hasAttachmentChanges(): bool
    {
        return $this->hasFile('photos')
            || $this->hasFile('documents')
            || $this->hasFile('video')
            || $this->removedAttachmentIds() !== [];
    }

    private function removedAttachmentIds(): array
    {
        return collect($this->input('removed_attachment_ids', []))
            ->filter(fn ($id) => filter_var($id, FILTER_VALIDATE_INT) !== false && (int) $id > 0)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }
}
