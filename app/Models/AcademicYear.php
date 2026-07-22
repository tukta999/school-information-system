<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'year_be',
    'year_ce',
    'start_date',
    'end_date',
    'status',
    'closed_at',
    'closed_by',
    'notes',
    'school_id',
])]
class AcademicYear extends Model
{
    use HasFactory;

    protected $attributes = [
        'status' => self::STATUS_SETUP,
    ];

    public const STATUS_SETUP = 'setup';

    public const STATUS_OPEN = 'open';

    public const STATUS_CLOSED = 'closed';

    public const ALLOWED_STATUSES = [
        self::STATUS_SETUP,
        self::STATUS_OPEN,
        self::STATUS_CLOSED,
    ];

    public const STATUS_LABELS = [
        self::STATUS_SETUP => 'เตรียมการ',
        self::STATUS_OPEN => 'เปิดใช้งาน',
        self::STATUS_CLOSED => 'ปิดแล้ว',
    ];

    public const MIN_VALID_YEAR_BE = 2565;

    public const PLANNING_YEARS_AHEAD = 1;

    public static function currentYearBe(): int
    {
        return (int) now()->year + 543;
    }

    public static function maxValidYearBe(): int
    {
        return self::currentYearBe() + self::PLANNING_YEARS_AHEAD;
    }

    public static function statusLabel(string $status): string
    {
        return self::STATUS_LABELS[$status] ?? $status;
    }

    protected function casts(): array
    {
        return [
            'year_be' => 'integer',
            'year_ce' => 'integer',
            'start_date' => 'date',
            'end_date' => 'date',
            'closed_at' => 'datetime',
        ];
    }

    public function terms(): HasMany
    {
        return $this->hasMany(AcademicTerm::class);
    }

    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    public function officialOrders(): HasMany
    {
        return $this->hasMany(OfficialOrder::class);
    }

    public function classGroups(): HasMany
    {
        return $this->hasMany(ClassGroup::class);
    }

    public function studentEnrollments(): HasMany
    {
        return $this->hasMany(StudentEnrollment::class);
    }

    public function studentImportBatches(): HasMany
    {
        return $this->hasMany(StudentImportBatch::class);
    }

    public function historicalEntryWindows(): HasMany
    {
        return $this->hasMany(HistoricalEntryWindow::class);
    }

    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function scopeOpen($query)
    {
        return $query->where('status', self::STATUS_OPEN);
    }

    public function scopeClosed($query)
    {
        return $query->where('status', self::STATUS_CLOSED);
    }

    public function scopeValidYear($query)
    {
        return $query
            ->where('year_be', '>=', self::MIN_VALID_YEAR_BE)
            ->where('year_be', '<=', self::maxValidYearBe());
    }

    public function isValidYear(): bool
    {
        return $this->year_be >= self::MIN_VALID_YEAR_BE
            && $this->year_be <= self::maxValidYearBe();
    }

    public function isSetup(): bool
    {
        return $this->status === self::STATUS_SETUP;
    }

    public function isOpen(): bool
    {
        return $this->status === self::STATUS_OPEN;
    }

    public function isClosed(): bool
    {
        return $this->status === self::STATUS_CLOSED;
    }

    protected static function booted(): void
    {
        static::saving(function (AcademicYear $academicYear) {
            if (! in_array($academicYear->status, self::ALLOWED_STATUSES, true)) {
                throw new \InvalidArgumentException('Invalid status for academic year.');
            }
        });

        static::creating(function (AcademicYear $academicYear) {
            if ($academicYear->year_be && ! $academicYear->year_ce) {
                $academicYear->year_ce = $academicYear->year_be - 543;
            }
        });

        static::updating(function (AcademicYear $academicYear) {
            if ($academicYear->isDirty('year_be')) {
                $academicYear->year_ce = $academicYear->year_be - 543;
            }
        });
    }
}
