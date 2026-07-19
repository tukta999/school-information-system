<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SpecialDutyAssignment extends Model
{
    use HasFactory;

    protected $fillable = [
        'special_duty_id',
        'personnel_id',
        'duty_role',
    ];

    public function specialDuty(): BelongsTo
    {
        return $this->belongsTo(SpecialDuty::class);
    }

    public function personnel(): BelongsTo
    {
        return $this->belongsTo(Personnel::class);
    }
}
