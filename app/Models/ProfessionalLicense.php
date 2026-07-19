<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'personnel_id',
    'license_type_id',
    'license_number',
    'issued_date',
    'expiry_date',
    'issuing_authority',
])]
class ProfessionalLicense extends Model
{
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'issued_date' => 'date',
            'expiry_date' => 'date',
        ];
    }

    public function personnel(): BelongsTo
    {
        return $this->belongsTo(Personnel::class);
    }

    public function licenseType(): BelongsTo
    {
        return $this->belongsTo(LicenseType::class);
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    public function getStatusAttribute(): string
    {
        if ($this->expiry_date === null) {
            return 'active';
        }

        $now = now()->startOfDay();
        $expiryDate = $this->expiry_date->startOfDay();

        if ($expiryDate < $now) {
            return 'expired';
        }

        $daysUntilExpiry = $now->diffInDays($expiryDate, false);

        $settings = LicenseNotificationSetting::first();
        $reminderDays = $settings ? $settings->reminder_days : [180, 90, 60, 30];
        $earliestReminder = !empty($reminderDays) ? max($reminderDays) : 30;

        if ($daysUntilExpiry <= $earliestReminder) {
            return 'expiring_soon';
        }

        return 'active';
    }

    public function scopeActive($query)
    {
        return $query->where(function ($q) {
            $q->whereNull('expiry_date')
                ->orWhere('expiry_date', '>=', now());
        });
    }

    public function scopeExpired($query)
    {
        return $query->whereNotNull('expiry_date')
            ->where('expiry_date', '<', now());
    }

    public function scopeExpiringSoon($query, ?int $days = null)
    {
        if ($days === null) {
            $settings = LicenseNotificationSetting::first();
            $reminderDays = $settings ? $settings->reminder_days : [180, 90, 60, 30];
            $days = !empty($reminderDays) ? max($reminderDays) : 30;
        }

        return $query->whereNotNull('expiry_date')
            ->where('expiry_date', '>=', now())
            ->where('expiry_date', '<=', now()->addDays($days));
    }
}
