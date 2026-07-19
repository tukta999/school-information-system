<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['year_be', 'year_ce', 'start_date', 'end_date', 'status', 'notes'])]
class AcademicYear extends Model
{
    use HasFactory;

    /**
     * ปี พ.ศ. แรกที่ AcademicCalendarSeeder เริ่มสร้างจริง (ดู AcademicCalendarSeeder::run())
     * ใช้กรองปีที่ไม่ถูกต้อง (เช่น ข้อมูลทดสอบที่หลุดเข้ามา) ออกจาก dropdown ที่ผู้ใช้เห็น
     */
    public const MIN_VALID_YEAR_BE = 2566;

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

    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function scopeOpen($query)
    {
        return $query->where('status', 'open');
    }

    public function scopeClosed($query)
    {
        return $query->where('status', 'closed');
    }

    public function scopeValidYear($query)
    {
        return $query
            ->where('year_be', '>=', self::MIN_VALID_YEAR_BE)
            ->where('year_be', '<=', (int) now()->year + 543);
    }

    public function isClosed(): bool
    {
        return $this->status === 'closed';
    }

    protected static function booted(): void
    {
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
