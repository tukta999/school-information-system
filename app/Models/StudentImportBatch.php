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
    'import_mode',
    'result_metrics_version',
    'original_filename',
    'stored_path',
    'checksum_sha256',
    'file_size_bytes',
    'status',
    'total_rows',
    'valid_rows',
    'invalid_rows',
    'new_students',
    'updated_students',
    'created_enrollments',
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

    public const MODE_CREATE_ONLY = 'create_only';

    public const MODE_UPDATE_ONLY = 'update_only';

    public const MODE_UPSERT = 'upsert';

    public const ALLOWED_IMPORT_MODES = [
        self::MODE_CREATE_ONLY,
        self::MODE_UPDATE_ONLY,
        self::MODE_UPSERT,
    ];

    public const IMPORT_MODE_LABELS = [
        self::MODE_CREATE_ONLY => 'เพิ่มใหม่เท่านั้น',
        self::MODE_UPDATE_ONLY => 'อัปเดตทะเบียนเดิมเท่านั้น',
        self::MODE_UPSERT => 'เพิ่มใหม่หรืออัปเดตทะเบียนเดิม',
    ];

    public const RESULT_METRICS_LEGACY = 1;

    public const RESULT_METRICS_DETAILED = 2;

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
        'import_mode' => self::MODE_UPSERT,
        'result_metrics_version' => self::RESULT_METRICS_DETAILED,
        'status' => self::STATUS_UPLOADED,
        'total_rows' => 0,
        'valid_rows' => 0,
        'invalid_rows' => 0,
        'new_students' => 0,
        'updated_students' => 0,
        'created_enrollments' => 0,
        'updated_enrollments' => 0,
        'created_class_groups' => 0,
    ];

    protected function casts(): array
    {
        return [
            'file_size_bytes' => 'integer',
            'result_metrics_version' => 'integer',
            'total_rows' => 'integer',
            'valid_rows' => 'integer',
            'invalid_rows' => 'integer',
            'new_students' => 'integer',
            'updated_students' => 'integer',
            'created_enrollments' => 'integer',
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

    public function importModeLabel(): string
    {
        return self::IMPORT_MODE_LABELS[$this->import_mode] ?? $this->import_mode;
    }

    protected static function booted(): void
    {
        static::saving(function (StudentImportBatch $batch) {
            if (! in_array($batch->status, self::ALLOWED_STATUSES, true)) {
                throw new \InvalidArgumentException('Invalid status for student import batch.');
            }

            if (! in_array($batch->import_mode, self::ALLOWED_IMPORT_MODES, true)) {
                throw new \InvalidArgumentException('Invalid import mode for student import batch.');
            }
        });
    }
}
