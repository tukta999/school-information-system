<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['personnel_id', 'organizational_unit_id', 'is_primary', 'start_date', 'end_date'])]
class PersonnelUnitAssignment extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public function personnel(): BelongsTo
    {
        return $this->belongsTo(Personnel::class);
    }

    public function organizationalUnit(): BelongsTo
    {
        return $this->belongsTo(OrganizationalUnit::class);
    }

    public function scopeCurrent($query)
    {
        return $query->where(function ($q) {
            $q->whereNull('end_date')
                ->orWhere('end_date', '>=', now());
        });
    }

    public function scopePrimary($query)
    {
        return $query->where('is_primary', true);
    }

    protected static function booted(): void
    {
        static::saving(function (PersonnelUnitAssignment $assignment) {
            if ($assignment->end_date && $assignment->start_date > $assignment->end_date) {
                throw new \InvalidArgumentException('End date must not be before start date.');
            }

            if ($assignment->is_primary) {
                $currentPrimaryExists = self::where('personnel_id', $assignment->personnel_id)
                    ->where('is_primary', true)
                    ->where('id', '!=', $assignment->id)
                    ->when($assignment->end_date, fn ($query) => $query->whereDate('start_date', '<=', $assignment->end_date))
                    ->where(fn ($query) => $query->whereNull('end_date')
                        ->orWhereDate('end_date', '>=', $assignment->start_date))
                    ->exists();

                if ($currentPrimaryExists) {
                    throw new \InvalidArgumentException('Personnel can only have one active primary assignment.');
                }
            }

            $overlappingExists = self::where('personnel_id', $assignment->personnel_id)
                ->where('organizational_unit_id', $assignment->organizational_unit_id)
                ->where('id', '!=', $assignment->id)
                ->when($assignment->end_date, fn ($query) => $query->whereDate('start_date', '<=', $assignment->end_date))
                ->where(fn ($query) => $query->whereNull('end_date')
                    ->orWhereDate('end_date', '>=', $assignment->start_date))
                ->exists();

            if ($overlappingExists) {
                throw new \InvalidArgumentException('Overlapping assignment detected for the same unit and personnel.');
            }
        });
    }
}
