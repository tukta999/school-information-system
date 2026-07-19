<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'personnel_id',
    'official_order_id',
    'position_id',
    'position_number',
    'start_date',
    'end_date',
    'notes',
])]
class PersonnelPositionHistory extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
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

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    public function scopeCurrent($query)
    {
        return $query->where(function ($q) {
            $q->whereNull('end_date')
                ->orWhere('end_date', '>', now());
        })->where('start_date', '<=', now());
    }

    protected static function booted(): void
    {
        static::saving(function (PersonnelPositionHistory $history) {
            if ($history->end_date && $history->start_date > $history->end_date) {
                throw new \InvalidArgumentException('End date must not be before start date.');
            }

            // Check for overlapping position history
            $overlapping = self::where('personnel_id', $history->personnel_id)
                ->where('id', '!=', $history->id ?? 0)
                ->where(function ($query) use ($history) {
                    $query->where(function ($q) use ($history) {
                        // Case 1: start_date falls within existing range
                        $q->where('start_date', '<=', $history->start_date)
                            ->where(function ($q2) use ($history) {
                                $q2->whereNull('end_date')
                                    ->orWhere('end_date', '>=', $history->start_date);
                            });
                    })->orWhere(function ($q) use ($history) {
                        // Case 2: end_date falls within existing range (if set)
                        if ($history->end_date) {
                            $q->where('start_date', '<=', $history->end_date)
                                ->where(function ($q2) use ($history) {
                                    $q2->whereNull('end_date')
                                        ->orWhere('end_date', '>=', $history->end_date);
                                });
                        }
                    })->orWhere(function ($q) use ($history) {
                        // Case 3: new range completely encompasses existing range
                        $q->where('start_date', '>=', $history->start_date);
                        if ($history->end_date) {
                            $q->where(function ($q2) use ($history) {
                                $q2->whereNull('end_date')
                                    ->orWhere('end_date', '<=', $history->end_date);
                            });
                        }
                    });
                })
                ->exists();

            if ($overlapping) {
                throw new \InvalidArgumentException('Overlapping position history detected for this personnel.');
            }
        });
    }
}
