<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'award_id',
    'student_enrollment_id',
    'student_code',
    'prefix',
    'first_name',
    'last_name',
    'class_code',
    'student_number',
])]
class AwardStudentRecipient extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'student_number' => 'integer',
        ];
    }

    public function award(): BelongsTo
    {
        return $this->belongsTo(Award::class);
    }

    public function studentEnrollment(): BelongsTo
    {
        return $this->belongsTo(StudentEnrollment::class);
    }

    protected static function booted(): void
    {
        static::saving(function (AwardStudentRecipient $recipient) {
            $award = $recipient->award_id ? Award::find($recipient->award_id) : null;
            $enrollment = $recipient->student_enrollment_id ? StudentEnrollment::find($recipient->student_enrollment_id) : null;

            if (! $award || ! $enrollment) {
                throw new \InvalidArgumentException('The selected award or student enrollment does not exist.');
            }

            if ($enrollment->academic_year_id !== $award->academic_year_id) {
                throw new \InvalidArgumentException('The student enrollment must belong to the same academic year as the award.');
            }
        });
    }
}
