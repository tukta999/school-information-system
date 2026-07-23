<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['parent_id', 'code', 'name_th', 'unit_type', 'is_active', 'sort_order', 'school_id'])]
class OrganizationalUnit extends Model
{
    use HasFactory;

    public const TYPE_ADMINISTRATION_GROUP = 'administration_group';

    public const TYPE_SUBJECT_GROUP = 'subject_group';

    public const TYPE_WORK = 'work';

    public const ALLOWED_TYPES = [
        self::TYPE_ADMINISTRATION_GROUP,
        self::TYPE_SUBJECT_GROUP,
        self::TYPE_WORK,
    ];

    public const TYPE_LABELS = [
        self::TYPE_ADMINISTRATION_GROUP => 'ฝ่าย',
        self::TYPE_SUBJECT_GROUP => 'กลุ่มสาระ',
        self::TYPE_WORK => 'งาน',
    ];

    public const REFERENCE_RELATIONS = [
        'personnelAssignments',
        'projectReferences',
        'activityReferences',
        'specialDuties',
        'awards',
        'historicalEntryWindowUnits',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(OrganizationalUnit::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(OrganizationalUnit::class, 'parent_id');
    }

    public function personnelAssignments(): HasMany
    {
        return $this->hasMany(PersonnelUnitAssignment::class);
    }

    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class, 'project_organizational_units')
            ->withPivot('responsibility_role')
            ->withTimestamps();
    }

    public function activities(): BelongsToMany
    {
        return $this->belongsToMany(Activity::class, 'activity_organizational_units')
            ->withPivot('responsibility_role')
            ->withTimestamps();
    }

    public function projectReferences(): BelongsToMany
    {
        return $this->belongsToMany(Project::class, 'project_organizational_units')
            ->withoutGlobalScope(Scopes\AcademicYearScope::class)
            ->withPivot('responsibility_role')
            ->withTimestamps();
    }

    public function activityReferences(): BelongsToMany
    {
        return $this->belongsToMany(Activity::class, 'activity_organizational_units')
            ->withoutGlobalScope(Scopes\AcademicYearScope::class)
            ->withPivot('responsibility_role')
            ->withTimestamps();
    }

    public function specialDuties(): HasMany
    {
        return $this->hasMany(SpecialDuty::class);
    }

    public function awards(): HasMany
    {
        return $this->hasMany(Award::class);
    }

    public function historicalEntryWindowUnits(): HasMany
    {
        return $this->hasMany(HistoricalEntryWindowUnit::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function getUnitTypeLabelAttribute(): string
    {
        return self::TYPE_LABELS[$this->unit_type] ?? $this->unit_type;
    }

    public function getReferenceCountAttribute(): int
    {
        return array_sum(array_map(function (string $relation): int {
            $countAttribute = str($relation)->snake()->append('_count')->toString();

            return (int) ($this->attributes[$countAttribute] ?? 0);
        }, self::REFERENCE_RELATIONS));
    }

    public function hasReferences(): bool
    {
        foreach (self::REFERENCE_RELATIONS as $relation) {
            if ($this->{$relation}()->exists()) {
                return true;
            }
        }

        return false;
    }

    protected static function booted(): void
    {
        static::saving(function (OrganizationalUnit $unit) {
            if (! $unit->exists) {
                return;
            }

            if ($unit->parent_id === $unit->id) {
                throw new \InvalidArgumentException('A unit cannot be its own parent.');
            }

            if ($unit->parent_id && $unit->isDirty('parent_id')) {
                if (self::hasCircularReference($unit->id, $unit->parent_id)) {
                    throw new \InvalidArgumentException('Circular reference detected in organizational structure.');
                }
            }
        });
    }

    private static function hasCircularReference(int $unitId, ?int $parentId): bool
    {
        if ($parentId === null) {
            return false;
        }

        if ($parentId === $unitId) {
            return true;
        }

        $parent = self::find($parentId);
        if (! $parent) {
            return false;
        }

        return self::hasCircularReference($unitId, $parent->parent_id);
    }
}
