<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class HistoricalEntryWindowCancelled
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public int $historicalEntryWindowId,
        public int $academicYearId,
        public int $actorUserId,
        public string $cancellationReason,
    ) {
    }
}
