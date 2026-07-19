<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['selection_mode', 'manual_academic_year_id', 'updated_by'])]
class AcademicCalendarSetting extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'manual_academic_year_id' => 'integer',
            'updated_by' => 'integer',
        ];
    }

    public function manualAcademicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'manual_academic_year_id');
    }

    public function updatedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
