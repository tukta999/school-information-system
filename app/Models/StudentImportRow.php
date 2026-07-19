<?php

namespace App\Models;

use Database\Factories\StudentImportRowFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'student_import_batch_id',
    'row_number',
    'raw_data',
    'normalized_data',
    'status',
    'errors',
])]
class StudentImportRow extends Model
{
    /** @use HasFactory<StudentImportRowFactory> */
    use HasFactory;

    public const STATUS_VALID = 'valid';

    public const STATUS_INVALID = 'invalid';

    public const STATUS_IMPORTED = 'imported';

    public const STATUS_SKIPPED = 'skipped';

    public const ALLOWED_STATUSES = [
        self::STATUS_VALID,
        self::STATUS_INVALID,
        self::STATUS_IMPORTED,
        self::STATUS_SKIPPED,
    ];

    protected function casts(): array
    {
        return [
            'row_number' => 'integer',
            'raw_data' => 'array',
            'normalized_data' => 'array',
            'errors' => 'array',
        ];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(StudentImportBatch::class, 'student_import_batch_id');
    }

    public function scopeValid($query)
    {
        return $query->where('status', self::STATUS_VALID);
    }

    public function scopeInvalid($query)
    {
        return $query->where('status', self::STATUS_INVALID);
    }

    protected static function booted(): void
    {
        static::saving(function (StudentImportRow $row) {
            if (! in_array($row->status, self::ALLOWED_STATUSES, true)) {
                throw new \InvalidArgumentException('Invalid status for student import row.');
            }
        });
    }
}
