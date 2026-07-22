<?php

namespace App\Models;

use Database\Factories\StudentEnrollmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'student_id',
    'academic_year_id',
    'class_group_id',
    'student_number',
    'status',
    'prefix_snapshot',
    'gender_snapshot',
    'first_name_snapshot',
    'last_name_snapshot',
])]
class StudentEnrollment extends Model
{
    /** @use HasFactory<StudentEnrollmentFactory> */
    use HasFactory;

    public const STATUS_ENROLLED = 'enrolled';

    public const MAX_STUDENT_NUMBER = 65535;

    public const STATUS_GRADUATED = 'graduated';

    public const STATUS_TRANSFERRED = 'transferred';

    public const STATUS_WITHDRAWN = 'withdrawn';

    public const ALLOWED_STATUSES = [
        self::STATUS_ENROLLED,
        self::STATUS_GRADUATED,
        self::STATUS_TRANSFERRED,
        self::STATUS_WITHDRAWN,
    ];

    public const STATUS_LABELS = [
        self::STATUS_ENROLLED => 'กำลังศึกษา',
        self::STATUS_GRADUATED => 'จบการศึกษา',
        self::STATUS_TRANSFERRED => 'ย้ายออก',
        self::STATUS_WITHDRAWN => 'ออกกลางคัน',
    ];

    protected $attributes = [
        'status' => self::STATUS_ENROLLED,
        'gender_snapshot' => Student::GENDER_UNSPECIFIED,
    ];

    public static function statusLabel(string $status): string
    {
        return self::STATUS_LABELS[$status] ?? $status;
    }

    protected function casts(): array
    {
        return [
            'student_number' => 'integer',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function classGroup(): BelongsTo
    {
        return $this->belongsTo(ClassGroup::class);
    }

    public function scopeForYear($query, int $academicYearId)
    {
        return $query->where('academic_year_id', $academicYearId);
    }

    public function scopeForClassGroup($query, int $classGroupId)
    {
        return $query->where('class_group_id', $classGroupId);
    }

    public function scopeEnrolled($query)
    {
        return $query->where('status', self::STATUS_ENROLLED);
    }

    protected static function booted(): void
    {
        static::saving(function (StudentEnrollment $enrollment) {
            if (! in_array($enrollment->status, self::ALLOWED_STATUSES, true)) {
                throw new \InvalidArgumentException('Invalid status for student enrollment.');
            }

            if (! in_array($enrollment->gender_snapshot, Student::ALLOWED_GENDERS, true)) {
                throw new \InvalidArgumentException('Invalid gender snapshot for student enrollment.');
            }

            if (
                $enrollment->student_number === null
                || $enrollment->student_number < 1
                || $enrollment->student_number > self::MAX_STUDENT_NUMBER
            ) {
                throw new \InvalidArgumentException('student_number must be between 1 and '.self::MAX_STUDENT_NUMBER.'.');
            }

            $classGroup = $enrollment->class_group_id ? ClassGroup::find($enrollment->class_group_id) : null;

            if (! $classGroup || $classGroup->academic_year_id !== $enrollment->academic_year_id) {
                throw new \InvalidArgumentException('The class group must belong to the same academic year as the enrollment.');
            }
        });
    }
}
