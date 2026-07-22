<?php

namespace App\Http\Requests;

use App\Models\AcademicYear;
use App\Models\ClassGroup;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Services\AcademicCalendarService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateStudentRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $usesLegacyIdentityFields = ! $this->exists('prefix_snapshot') && $this->exists('prefix');
        $prefixSnapshot = $this->input('prefix_snapshot', $this->input('prefix'));
        $genderSnapshot = $this->input('gender_snapshot', $this->input('gender'));

        if (! $this->exists('gender_snapshot') && ! $this->exists('gender')) {
            $genderSnapshot = Student::genderFromPrefix(is_scalar($prefixSnapshot) ? (string) $prefixSnapshot : null);
        }

        $identity = [
            'prefix_snapshot' => $prefixSnapshot,
            'gender_snapshot' => $genderSnapshot,
            'first_name_snapshot' => $this->input('first_name_snapshot', $this->input('first_name')),
            'last_name_snapshot' => $this->input('last_name_snapshot', $this->input('last_name')),
        ];

        if ($usesLegacyIdentityFields && ! $this->exists('sync_master_identity')) {
            $identity['sync_master_identity'] = true;
        }

        $this->merge($identity);
    }

    public function authorize(): bool
    {
        return $this->user()->can('students.manage');
    }

    public function rules(): array
    {
        /** @var Student $student */
        $student = $this->route('student');
        $academicYearId = is_scalar($this->input('academic_year_id')) ? $this->input('academic_year_id') : null;
        $classGroupId = is_scalar($this->input('class_group_id')) ? $this->input('class_group_id') : null;
        $enrollmentId = StudentEnrollment::where('student_id', $student->id)
            ->where('academic_year_id', $academicYearId)
            ->value('id');

        $studentNumberRule = Rule::unique('student_enrollments', 'student_number')
            ->where(fn ($query) => $query
                ->where('academic_year_id', $academicYearId)
                ->where('class_group_id', $classGroupId));

        if ($enrollmentId) {
            $studentNumberRule->ignore($enrollmentId);
        }

        return [
            'student_code' => ['bail', 'required', 'string', 'size:5', 'regex:/^\d{5}$/', Rule::unique('students', 'student_code')->ignore($student->id)],
            'prefix_snapshot' => ['required', 'string', 'max:50'],
            'gender_snapshot' => ['required', Rule::in(Student::SELECTABLE_GENDERS)],
            'first_name_snapshot' => ['required', 'string', 'max:255'],
            'last_name_snapshot' => ['required', 'string', 'max:255'],
            'sync_master_identity' => ['sometimes', 'boolean'],
            'status' => ['required', Rule::in(Student::ALLOWED_STATUSES)],
            'academic_year_id' => [
                'bail',
                'required',
                'integer',
                Rule::exists('academic_years', 'id')->where(fn ($query) => $query
                    ->where('year_be', '>=', AcademicYear::MIN_VALID_YEAR_BE)
                    ->where('year_be', '<=', AcademicYear::maxValidYearBe())),
            ],
            'class_group_id' => ['bail', 'required', 'integer', 'exists:class_groups,id'],
            'student_number' => ['bail', 'required', 'integer', 'min:1', 'max:'.StudentEnrollment::MAX_STUDENT_NUMBER, $studentNumberRule],
            'enrollment_status' => ['required', Rule::in(StudentEnrollment::ALLOWED_STATUSES)],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->has('academic_year_id') || $validator->errors()->has('class_group_id')) {
                return;
            }

            /** @var Student $student */
            $student = $this->route('student');
            $academicYearId = $this->input('academic_year_id');
            $classGroupId = $this->input('class_group_id');

            if ($academicYearId) {
                $enrollmentExists = StudentEnrollment::where('student_id', $student->id)
                    ->where('academic_year_id', $academicYearId)
                    ->exists();

                if (! $enrollmentExists) {
                    $validator->errors()->add('academic_year_id', 'ไม่พบข้อมูลการลงทะเบียนของนักเรียนคนนี้ในปีการศึกษาที่เลือก');
                }
            }

            if (! $classGroupId || ! $academicYearId) {
                return;
            }

            $classGroup = ClassGroup::where('id', $classGroupId)
                ->where('academic_year_id', $academicYearId)
                ->active()
                ->first();

            if (! $classGroup) {
                $validator->errors()->add('class_group_id', 'ไม่พบห้องเรียนที่เปิดใช้งานในปีการศึกษาที่เลือก');
            }

            $year = AcademicYear::validYear()->find($academicYearId);

            if ($year && ! app(AcademicCalendarService::class)->canEnterHistoricalData(
                $this->user(),
                $year->id,
                null,
                'students',
            )) {
                $validator->errors()->add('academic_year_id', 'ปีการศึกษานี้ปิดรับข้อมูลและไม่มีรอบกรอกข้อมูลย้อนหลังที่ใช้งานได้');
            }
        });
    }

    public function messages(): array
    {
        return [
            ...(new StoreStudentRequest)->messages(),
            'prefix_snapshot.required' => 'กรุณากรอกคำนำหน้าชื่อสำหรับปีการศึกษานี้',
            'gender_snapshot.required' => 'กรุณาเลือกเพศสำหรับปีการศึกษานี้',
            'gender_snapshot.in' => 'เพศสำหรับปีการศึกษานี้ไม่ถูกต้อง',
            'first_name_snapshot.required' => 'กรุณากรอกชื่อสำหรับปีการศึกษานี้',
            'last_name_snapshot.required' => 'กรุณากรอกนามสกุลสำหรับปีการศึกษานี้',
        ];
    }
}
