<?php

namespace App\Services;

use App\Models\LicenseNotificationSetting;
use App\Models\ProfessionalLicense;
use Illuminate\Support\Collection;

class LicenseExpiryService
{
    public function getLicensesDueForReminder(): Collection
    {
        $settings = LicenseNotificationSetting::first();

        if (!$settings || !$settings->in_app_enabled) {
            return collect();
        }

        $reminderDays = $settings->reminder_days;

        if (empty($reminderDays)) {
            return collect();
        }

        $today = now()->startOfDay();
        $licenses = collect();

        foreach ($reminderDays as $days) {
            $targetDate = $today->copy()->addDays($days);

            $matchingLicenses = ProfessionalLicense::whereNotNull('expiry_date')
                ->whereDate('expiry_date', $targetDate)
                ->with(['personnel', 'licenseType'])
                ->get()
                ->map(function ($license) use ($days) {
                    return [
                        'license' => $license,
                        'days_until_expiry' => $days,
                        'reminder_type' => $days,
                    ];
                });

            $licenses = $licenses->merge($matchingLicenses);
        }

        return $licenses;
    }

    public function getExpiringLicenses(?int $withinDays = null): Collection
    {
        if ($withinDays === null) {
            $settings = LicenseNotificationSetting::first();
            $reminderDays = $settings ? $settings->reminder_days : [180, 90, 60, 30];
            $withinDays = !empty($reminderDays) ? max($reminderDays) : 30;
        }

        return ProfessionalLicense::expiringSoon($withinDays)
            ->with(['personnel', 'licenseType'])
            ->get();
    }

    public function getExpiredLicenses(): Collection
    {
        return ProfessionalLicense::expired()
            ->with(['personnel', 'licenseType'])
            ->get();
    }

    public function getLicenseStatus(ProfessionalLicense $license): string
    {
        return $license->status;
    }
}
