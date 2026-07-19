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
}
