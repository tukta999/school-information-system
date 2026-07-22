<?php

namespace App\Models;

use Database\Factories\StudentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['student_code', 'prefix', 'gender', 'first_name', 'last_name', 'status'])]
class Student extends Model
{
    /** @use HasFactory<StudentFactory> */
    use HasFactory, SoftDeletes;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_GRADUATED = 'graduated';

    public const STATUS_TRANSFERRED = 'transferred';

    public const STATUS_INACTIVE = 'inactive';

    public const GENDER_MALE = 'male';

    public const GENDER_FEMALE = 'female';

    public const GENDER_UNSPECIFIED = 'unspecified';

    public const SELECTABLE_GENDERS = [
        self::GENDER_MALE,
        self::GENDER_FEMALE,
    ];

    public const ALLOWED_GENDERS = [
        self::GENDER_MALE,
        self::GENDER_FEMALE,
        self::GENDER_UNSPECIFIED,
    ];

    public const GENDER_LABELS = [
        self::GENDER_MALE => 'ชาย',
        self::GENDER_FEMALE => 'หญิง',
        self::GENDER_UNSPECIFIED => 'ไม่ระบุ',
    ];

    public const ALLOWED_STATUSES = [
        self::STATUS_ACTIVE,
        self::STATUS_GRADUATED,
        self::STATUS_TRANSFERRED,
        self::STATUS_INACTIVE,
    ];

    public const STATUS_LABELS = [
        self::STATUS_ACTIVE => 'กำลังใช้งาน',
        self::STATUS_INACTIVE => 'ไม่ใช้งาน',
        self::STATUS_GRADUATED => 'จบการศึกษา',
        self::STATUS_TRANSFERRED => 'ย้ายออก',
    ];

    protected $attributes = [
        'status' => self::STATUS_ACTIVE,
        'gender' => self::GENDER_UNSPECIFIED,
    ];

    public static function statusLabel(string $status): string
    {
        return self::STATUS_LABELS[$status] ?? $status;
    }

    public static function genderLabel(string $gender): string
    {
        return self::GENDER_LABELS[$gender] ?? $gender;
    }

    public static function genderFromPrefix(?string $prefix): string
    {
        $normalized = preg_replace('/[\s.]+/u', '', mb_strtolower(trim((string) $prefix))) ?? '';

        return match ($normalized) {
            'เด็กชาย', 'ดช', 'นาย', 'ชาย', 'สามเณร', 'พระ', 'พระภิกษุ' => self::GENDER_MALE,
            'เด็กหญิง', 'ดญ', 'นางสาว', 'นส', 'นาง', 'หญิง' => self::GENDER_FEMALE,
            default => self::GENDER_UNSPECIFIED,
        };
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(StudentEnrollment::class);
    }

    public function scopeByCode($query, string $studentCode)
    {
        return $query->where('student_code', $studentCode);
    }

    public function scopeSearchName($query, string $term)
    {
        return $query->where(function ($q) use ($term) {
            $q->where('first_name', 'like', "%{$term}%")
                ->orWhere('last_name', 'like', "%{$term}%");
        });
    }

    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    protected static function booted(): void
    {
        static::saving(function (Student $student) {
            if (! in_array($student->status, self::ALLOWED_STATUSES, true)) {
                throw new \InvalidArgumentException('Invalid status for student.');
            }

            if (! in_array($student->gender, self::ALLOWED_GENDERS, true)) {
                throw new \InvalidArgumentException('Invalid gender for student.');
            }
        });
    }
}
