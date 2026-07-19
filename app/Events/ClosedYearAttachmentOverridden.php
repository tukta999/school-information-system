<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ClosedYearAttachmentOverridden
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public int $academicYearId,
        public int $actorUserId,
        public string $action,
        public string $attachableType,
        public int $attachableId,
        public ?int $attachmentId,
        public string $reason,
    ) {
    }
}
