<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'personnel_id',
    'degree_level_id',
    'qualification_name',
    'institution_name',
    'country',
    'graduation_date',
    'notes',
])]
class EducationRecord extends Model
{
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'graduation_date' => 'date',
        ];
    }

    public function personnel(): BelongsTo
    {
        return $this->belongsTo(Personnel::class);
    }

    public function degreeLevel(): BelongsTo
    {
        return $this->belongsTo(DegreeLevel::class);
    }

    public function majors(): BelongsToMany
    {
        return $this->belongsToMany(Major::class, 'education_record_majors')
            ->withPivot('major_type')
            ->withTimestamps();
    }

    public function primaryMajor(): BelongsToMany
    {
        return $this->majors()->wherePivot('major_type', 'primary');
    }

    public function secondaryMajors(): BelongsToMany
    {
        return $this->majors()->wherePivot('major_type', 'secondary');
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    protected static function booted(): void
    {
        static::deleting(function (EducationRecord $record) {
            // When soft deleting, we don't need to manually delete pivot records
            // as they will be handled by cascadeOnDelete in the migration
            if ($record->isForceDeleting()) {
                $record->majors()->detach();
            }
        });
    }
}
