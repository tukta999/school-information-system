<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'teaching_load_id',
    'subject_id',
    'subject_code',
    'subject_name',
    'class_group_id',
    'periods_per_week',
    'minutes_per_period',
    'notes',
])]
class TeachingAssignment extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'periods_per_week' => 'integer',
            'minutes_per_period' => 'integer',
        ];
    }

    public function teachingLoad(): BelongsTo
    {
        return $this->belongsTo(TeachingLoad::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function classGroup(): BelongsTo
    {
        return $this->belongsTo(ClassGroup::class);
    }

    public function totalMinutesPerWeek(): int
    {
        return $this->periods_per_week * $this->minutes_per_period;
    }

    public function totalHoursDecimal(): float
    {
        return round($this->totalMinutesPerWeek() / 60, 2);
    }

    public function totalHoursAndMinutes(): array
    {
        $totalMinutes = $this->totalMinutesPerWeek();

        return [
            'hours' => intdiv($totalMinutes, 60),
            'minutes' => $totalMinutes % 60,
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (TeachingAssignment $assignment) {
            if (! $assignment->periods_per_week || $assignment->periods_per_week <= 0) {
                throw new \InvalidArgumentException('periods_per_week must be greater than 0.');
            }

            if (! $assignment->minutes_per_period || $assignment->minutes_per_period <= 0) {
                throw new \InvalidArgumentException('minutes_per_period must be greater than 0.');
            }

            $teachingLoad = $assignment->teaching_load_id ? TeachingLoad::find($assignment->teaching_load_id) : null;
            $classGroup = $assignment->class_group_id ? ClassGroup::find($assignment->class_group_id) : null;

            if (! $teachingLoad || ! $classGroup) {
                return;
            }

            $academicTerm = $teachingLoad->academicTerm;

            if (! $academicTerm || $classGroup->academic_year_id !== $academicTerm->academic_year_id) {
                throw new \InvalidArgumentException('The class group must belong to the same academic year as the teaching load term.');
            }
        });
    }
}
