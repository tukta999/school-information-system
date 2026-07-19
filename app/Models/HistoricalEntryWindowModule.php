<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['historical_entry_window_id', 'module'])]
class HistoricalEntryWindowModule extends Model
{
    use HasFactory;

    public function historicalEntryWindow(): BelongsTo
    {
        return $this->belongsTo(HistoricalEntryWindow::class);
    }

    protected static function booted(): void
    {
        static::saving(function (HistoricalEntryWindowModule $module) {
            if (! in_array($module->module, HistoricalEntryWindow::ALLOWED_MODULES, true)) {
                throw new \InvalidArgumentException("Module '{$module->module}' is not in the allowlist.");
            }
        });
    }
}
