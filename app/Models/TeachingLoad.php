<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'personnel_id',
    'academic_term_id',
    'status',
    'submitted_at',
    'submitted_by',
    'reviewed_at',
    'reviewed_by',
    'rejection_reason',
])]
class TeachingLoad extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const ALLOWED_STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_PENDING,
        self::STATUS_APPROVED,
        self::STATUS_REJECTED,
    ];

    protected $attributes = [
        'status' => self::STATUS_DRAFT,
    ];

    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function personnel(): BelongsTo
    {
        return $this->belongsTo(Personnel::class);
    }

    public function academicTerm(): BelongsTo
    {
        return $this->belongsTo(AcademicTerm::class);
    }

    public function submittedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function reviewedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function teachingAssignments(): HasMany
    {
        return $this->hasMany(TeachingAssignment::class);
    }

    public function totalMinutesPerWeek(): int
    {
        return $this->teachingAssignments->sum(
            fn (TeachingAssignment $assignment) => $assignment->totalMinutesPerWeek()
        );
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

    public function scopeStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    public function scopeOwnedBy($query, int $personnelId)
    {
        return $query->where('personnel_id', $personnelId);
    }

    public function scopeApproved($query)
    {
        return $query->where('status', self::STATUS_APPROVED);
    }

    public function scopeForTerm($query, int $academicTermId)
    {
        return $query->where('academic_term_id', $academicTermId);
    }

    public function scopeForYear($query, int $academicYearId)
    {
        return $query->whereHas('academicTerm', function ($q) use ($academicYearId) {
            $q->where('academic_year_id', $academicYearId);
        });
    }

    protected static function booted(): void
    {
        static::saving(function (TeachingLoad $teachingLoad) {
            if (! in_array($teachingLoad->status, self::ALLOWED_STATUSES, true)) {
                throw new \InvalidArgumentException('Invalid status for teaching load.');
            }
        });
    }
}
