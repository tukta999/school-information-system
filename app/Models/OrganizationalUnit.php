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

    public function specialDuties(): HasMany
    {
        return $this->hasMany(SpecialDuty::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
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
