<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'code',
    'name_th',
    'rank_order',
    'is_active',
])]
class AcademicRank extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'rank_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function personnelRankHistories(): HasMany
    {
        return $this->hasMany(PersonnelRankHistory::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('rank_order')->orderBy('name_th');
    }

    public function getReferenceCountAttribute(): int
    {
        return (int) ($this->attributes['personnel_rank_histories_count'] ?? 0);
    }

    public function hasReferences(): bool
    {
        return $this->personnelRankHistories()->exists();
    }
}
