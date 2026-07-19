<?php

namespace App\Models;

use Database\Factories\StudentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['student_code', 'prefix', 'first_name', 'last_name', 'status'])]
class Student extends Model
{
    /** @use HasFactory<StudentFactory> */
    use HasFactory, SoftDeletes;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_GRADUATED = 'graduated';

    public const STATUS_TRANSFERRED = 'transferred';

    public const STATUS_INACTIVE = 'inactive';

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
    ];

    public static function statusLabel(string $status): string
    {
        return self::STATUS_LABELS[$status] ?? $status;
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
        });
    }
}
