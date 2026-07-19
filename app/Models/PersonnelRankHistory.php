<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'personnel_id',
    'official_order_id',
    'academic_rank_id',
    'effective_date',
    'notes',
])]
class PersonnelRankHistory extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'effective_date' => 'date',
        ];
    }

    public function personnel(): BelongsTo
    {
        return $this->belongsTo(Personnel::class);
    }

    public function officialOrder(): BelongsTo
    {
        return $this->belongsTo(OfficialOrder::class);
    }

    public function academicRank(): BelongsTo
    {
        return $this->belongsTo(AcademicRank::class);
    }

    public function scopeCurrent($query)
    {
        return $query->where('effective_date', '<=', now())
            ->orderByDesc('effective_date')
            ->limit(1);
    }
}
