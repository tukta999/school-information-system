<?php

namespace App\Models;

use Database\Factories\StudentImportBatchFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'academic_year_id',
    'original_filename',
    'stored_path',
    'checksum_sha256',
    'file_size_bytes',
    'status',
    'total_rows',
    'valid_rows',
    'invalid_rows',
    'new_students',
    'updated_enrollments',
    'created_class_groups',
    'uploaded_by',
    'confirmed_at',
    'completed_at',
    'failure_message',
])]
class StudentImportBatch extends Model
{
    /** @use HasFactory<StudentImportBatchFactory> */
    use HasFactory;

    public const STATUS_UPLOADED = 'uploaded';

    public const STATUS_VALIDATING = 'validating';

    public const STATUS_READY = 'ready';

    public const STATUS_IMPORTING = 'importing';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_FAILED = 'failed';

    public const STATUS_CANCELLED = 'cancelled';

    public const ALLOWED_STATUSES = [
        self::STATUS_UPLOADED,
        self::STATUS_VALIDATING,
        self::STATUS_READY,
        self::STATUS_IMPORTING,
        self::STATUS_COMPLETED,
        self::STATUS_FAILED,
        self::STATUS_CANCELLED,
    ];

    protected $attributes = [
        'status' => self::STATUS_UPLOADED,
        'total_rows' => 0,
        'valid_rows' => 0,
        'invalid_rows' => 0,
        'new_students' => 0,
        'updated_enrollments' => 0,
        'created_class_groups' => 0,
    ];

    protected function casts(): array
    {
        return [
            'file_size_bytes' => 'integer',
            'total_rows' => 'integer',
            'valid_rows' => 'integer',
            'invalid_rows' => 'integer',
            'new_students' => 'integer',
            'updated_enrollments' => 'integer',
            'created_class_groups' => 'integer',
            'confirmed_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function rows(): HasMany
    {
        return $this->hasMany(StudentImportRow::class);
    }

    protected static function booted(): void
    {
        static::saving(function (StudentImportBatch $batch) {
            if (! in_array($batch->status, self::ALLOWED_STATUSES, true)) {
                throw new \InvalidArgumentException('Invalid status for student import batch.');
            }
        });
    }
}
