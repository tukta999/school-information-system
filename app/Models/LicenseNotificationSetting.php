<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'reminder_days',
    'in_app_enabled',
    'email_enabled',
    'updated_by',
])]
class LicenseNotificationSetting extends Model
{
    protected function casts(): array
    {
        return [
            'reminder_days' => 'array',
            'in_app_enabled' => 'boolean',
            'email_enabled' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (LicenseNotificationSetting $settings) {
            if ($settings->reminder_days === null) {
                $settings->reminder_days = [180, 90, 60, 30];
            }
        });

        static::saving(function (LicenseNotificationSetting $settings) {
            if (!is_array($settings->reminder_days)) {
                throw new \InvalidArgumentException('reminder_days must be an array.');
            }

            foreach ($settings->reminder_days as $days) {
                if (!is_int($days) || $days <= 0 || $days > 365) {
                    throw new \InvalidArgumentException('Each reminder_days value must be a positive integer not exceeding 365.');
                }
            }

            // Check for duplicates
            if (count($settings->reminder_days) !== count(array_unique($settings->reminder_days))) {
                throw new \InvalidArgumentException('reminder_days must not contain duplicate values.');
            }
        });
    }
}
