<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'award_id',
    'personnel_id',
    'duty_role',
    'prefix',
    'first_name',
    'last_name',
])]
class AwardPersonnel extends Model
{
    use HasFactory;

    protected $table = 'award_personnel';

    public function award(): BelongsTo
    {
        return $this->belongsTo(Award::class);
    }

    public function personnel(): BelongsTo
    {
        return $this->belongsTo(Personnel::class);
    }
}
