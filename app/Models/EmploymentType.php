<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'name_th', 'is_active', 'sort_order'])]
class EmploymentType extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function personnel(): HasMany
    {
        return $this->hasMany(Personnel::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
