<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['historical_entry_window_id', 'organizational_unit_id'])]
class HistoricalEntryWindowUnit extends Model
{
    use HasFactory;

    public function historicalEntryWindow(): BelongsTo
    {
        return $this->belongsTo(HistoricalEntryWindow::class);
    }

    public function organizationalUnit(): BelongsTo
    {
        return $this->belongsTo(OrganizationalUnit::class);
    }
}
