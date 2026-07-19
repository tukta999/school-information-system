<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'academic_year_id',
    'academic_term_id',
    'scope_type',
    'opens_at',
    'entry_closes_at',
    'review_closes_at',
    'reason',
    'created_by',
    'cancelled_at',
    'cancelled_by',
    'cancellation_reason',
])]
class HistoricalEntryWindow extends Model
{
    use HasFactory;

    public const SCOPE_ALL = 'all';

    public const SCOPE_UNITS = 'units';

    public const SCOPE_PERSONNEL = 'personnel';

    public const ALLOWED_SCOPE_TYPES = [
        self::SCOPE_ALL,
        self::SCOPE_UNITS,
        self::SCOPE_PERSONNEL,
    ];

    public const ALLOWED_MODULES = [
        'projects',
        'activities',
        'official_orders',
        'teaching_assignments',
        'special_duties',
        'student_awards',
        'school_awards',
        'trainings',
        'leave_requests',
        'students',
    ];

    public const STATUS_SCHEDULED = 'scheduled';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_ENTRY_CLOSED = 'entry_closed';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    protected function casts(): array
    {
        return [
            'opens_at' => 'datetime',
            'entry_closes_at' => 'datetime',
            'review_closes_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function academicTerm(): BelongsTo
    {
        return $this->belongsTo(AcademicTerm::class);
    }

    public function createdByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function cancelledByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function modules(): HasMany
    {
        return $this->hasMany(HistoricalEntryWindowModule::class);
    }

    public function units(): HasMany
    {
        return $this->hasMany(HistoricalEntryWindowUnit::class);
    }

    public function personnel(): HasMany
    {
        return $this->hasMany(HistoricalEntryWindowPersonnel::class);
    }

    public function isCancelled(): bool
    {
        return $this->cancelled_at !== null;
    }

    public function status(): string
    {
        if ($this->isCancelled()) {
            return self::STATUS_CANCELLED;
        }

        $now = now();

        if ($now->lt($this->opens_at)) {
            return self::STATUS_SCHEDULED;
        }

        if ($now->lte($this->entry_closes_at)) {
            return self::STATUS_ACTIVE;
        }

        if ($now->lte($this->review_closes_at)) {
            return self::STATUS_ENTRY_CLOSED;
        }

        return self::STATUS_COMPLETED;
    }

    public function scopeNotCancelled($query)
    {
        return $query->whereNull('cancelled_at');
    }

    public function scopeForYear($query, int $academicYearId)
    {
        return $query->where('academic_year_id', $academicYearId);
    }

    protected static function booted(): void
    {
        static::saving(function (HistoricalEntryWindow $window) {
            if (! in_array($window->scope_type, self::ALLOWED_SCOPE_TYPES, true)) {
                throw new \InvalidArgumentException('Invalid scope_type for historical entry window.');
            }

            $year = $window->academic_year_id ? AcademicYear::find($window->academic_year_id) : null;

            if (! $year || ! $year->isClosed()) {
                throw new \InvalidArgumentException('Historical entry windows can only be created for a closed academic year.');
            }

            if ($window->academic_term_id) {
                $term = AcademicTerm::find($window->academic_term_id);
                if (! $term || $term->academic_year_id !== $year->id) {
                    throw new \InvalidArgumentException('The selected term must belong to the same academic year.');
                }
            }

            if (empty($window->reason)) {
                throw new \InvalidArgumentException('Reason is required to open a historical entry window.');
            }

            if (! $window->opens_at || ! $window->entry_closes_at || ! $window->review_closes_at) {
                throw new \InvalidArgumentException('opens_at, entry_closes_at, and review_closes_at are required.');
            }

            if (! $window->opens_at->lt($window->entry_closes_at)) {
                throw new \InvalidArgumentException('opens_at must be before entry_closes_at.');
            }

            if ($window->entry_closes_at->gt($window->review_closes_at)) {
                throw new \InvalidArgumentException('entry_closes_at must not be after review_closes_at.');
            }
        });
    }
}
