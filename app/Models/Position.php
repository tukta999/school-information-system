<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'code',
    'name_th',
    'position_type',
    'is_management',
    'is_active',
    'sort_order',
])]
class Position extends Model
{
    use HasFactory;

    public const TYPE_TEACHER = 'teacher';

    public const TYPE_ADMINISTRATOR = 'administrator';

    public const TYPE_SUPPORT_STAFF = 'support_staff';

    public const ALLOWED_TYPES = [
        self::TYPE_TEACHER,
        self::TYPE_ADMINISTRATOR,
        self::TYPE_SUPPORT_STAFF,
    ];

    public const TYPE_LABELS = [
        self::TYPE_TEACHER => 'สายการสอน',
        self::TYPE_ADMINISTRATOR => 'บริหาร',
        self::TYPE_SUPPORT_STAFF => 'สนับสนุน',
    ];

    protected function casts(): array
    {
        return [
            'is_management' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function personnelPositionHistories(): HasMany
    {
        return $this->hasMany(PersonnelPositionHistory::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('name_th');
    }

    public function getPositionTypeLabelAttribute(): string
    {
        return self::TYPE_LABELS[$this->position_type] ?? $this->position_type;
    }

    public function getReferenceCountAttribute(): int
    {
        return (int) ($this->attributes['personnel_position_histories_count'] ?? 0);
    }

    public function hasReferences(): bool
    {
        return $this->personnelPositionHistories()->exists();
    }
}
