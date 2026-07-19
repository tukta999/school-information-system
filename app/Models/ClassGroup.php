<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['academic_year_id', 'grade_level', 'room_number', 'is_active'])]
class ClassGroup extends Model
{
    use HasFactory;

    public const MIN_GRADE_LEVEL = 1;

    public const MAX_GRADE_LEVEL = 6;

    public const MIN_ROOM_NUMBER = 1;

    public const MAX_ROOM_NUMBER = 99;

    protected function casts(): array
    {
        return [
            'grade_level' => 'integer',
            'room_number' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function teachingAssignments(): HasMany
    {
        return $this->hasMany(TeachingAssignment::class);
    }

    public function studentEnrollments(): HasMany
    {
        return $this->hasMany(StudentEnrollment::class);
    }

    public function displayName(): string
    {
        return "ม.{$this->grade_level}/{$this->room_number}";
    }

    public function scopeForYear($query, int $academicYearId)
    {
        return $query->where('academic_year_id', $academicYearId);
    }

    protected static function booted(): void
    {
        static::saving(function (ClassGroup $classGroup) {
            if (
                $classGroup->grade_level === null
                || $classGroup->grade_level < self::MIN_GRADE_LEVEL
                || $classGroup->grade_level > self::MAX_GRADE_LEVEL
            ) {
                throw new \InvalidArgumentException('grade_level must be between 1 and 6.');
            }

            if (
                $classGroup->room_number === null
                || $classGroup->room_number < self::MIN_ROOM_NUMBER
                || $classGroup->room_number > self::MAX_ROOM_NUMBER
            ) {
                throw new \InvalidArgumentException('room_number must be between 1 and 99.');
            }

            $classGroup->class_code = sprintf('%d%02d', $classGroup->grade_level, $classGroup->room_number);
        });
    }
}
