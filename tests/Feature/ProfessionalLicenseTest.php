<?php

namespace Tests\Feature;

use App\Models\LicenseNotificationSetting;
use App\Models\LicenseType;
use App\Models\Personnel;
use App\Models\ProfessionalLicense;
use App\Services\LicenseExpiryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfessionalLicenseTest extends TestCase
{
    use RefreshDatabase;

    public function test_personnel_can_have_multiple_licenses(): void
    {
        $personnel = Personnel::factory()->create();
        $type1 = LicenseType::factory()->create(['name_th' => 'ใบอนุญาตประกอบวิชาชีพครู']);
        $type2 = LicenseType::factory()->create(['name_th' => 'ใบอนุญาตผู้บริหาร']);

        ProfessionalLicense::create([
            'personnel_id' => $personnel->id,
            'license_type_id' => $type1->id,
            'license_number' => 'LIC-001',
            'issued_date' => now()->subYears(3),
            'expiry_date' => now()->addYears(2),
        ]);

        ProfessionalLicense::create([
            'personnel_id' => $personnel->id,
            'license_type_id' => $type2->id,
            'license_number' => 'LIC-002',
            'issued_date' => now()->subYears(2),
            'expiry_date' => now()->addYears(3),
        ]);

        $this->assertEquals(2, $personnel->professionalLicenses()->count());
    }

    public function test_license_can_have_renewal_history(): void
    {
        $personnel = Personnel::factory()->create();
        $type = LicenseType::factory()->create();

        $license1 = ProfessionalLicense::create([
            'personnel_id' => $personnel->id,
            'license_type_id' => $type->id,
            'license_number' => 'LIC-001',
            'issued_date' => now()->subYears(5),
            'expiry_date' => now()->subYears(2),
        ]);

        $license2 = ProfessionalLicense::create([
            'personnel_id' => $personnel->id,
            'license_type_id' => $type->id,
            'license_number' => 'LIC-001',
            'issued_date' => now()->subYears(2),
            'expiry_date' => now()->addYears(3),
        ]);

        $this->assertTrue($license1->exists);
        $this->assertTrue($license2->exists);
        $this->assertEquals(2, ProfessionalLicense::withTrashed()->count());
    }

    public function test_license_status_is_active_when_not_expired(): void
    {
        $personnel = Personnel::factory()->create();
        $type = LicenseType::factory()->create();

        $license = ProfessionalLicense::create([
            'personnel_id' => $personnel->id,
            'license_type_id' => $type->id,
            'license_number' => 'LIC-001',
            'expiry_date' => now()->addYears(2),
        ]);

        $this->assertEquals('active', $license->status);
    }

    public function test_license_status_is_expired_when_past_expiry(): void
    {
        $personnel = Personnel::factory()->create();
        $type = LicenseType::factory()->create();

        $license = ProfessionalLicense::create([
            'personnel_id' => $personnel->id,
            'license_type_id' => $type->id,
            'license_number' => 'LIC-001',
            'expiry_date' => now()->subDay(),
        ]);

        $this->assertEquals('expired', $license->status);
    }

    public function test_license_status_is_expiring_soon_within_reminder_days(): void
    {
        LicenseNotificationSetting::create([
            'reminder_days' => [180, 90, 60, 30],
        ]);

        $personnel = Personnel::factory()->create();
        $type = LicenseType::factory()->create();

        $license = ProfessionalLicense::create([
            'personnel_id' => $personnel->id,
            'license_type_id' => $type->id,
            'license_number' => 'LIC-001',
            'expiry_date' => now()->addDays(60),
        ]);

        $this->assertEquals('expiring_soon', $license->status);
    }

    public function test_license_status_is_active_when_no_expiry_date(): void
    {
        $personnel = Personnel::factory()->create();
        $type = LicenseType::factory()->create();

        $license = ProfessionalLicense::create([
            'personnel_id' => $personnel->id,
            'license_type_id' => $type->id,
            'license_number' => 'LIC-001',
            'expiry_date' => null,
        ]);

        $this->assertEquals('active', $license->status);
    }

    public function test_notification_settings_default_reminder_days(): void
    {
        $settings = LicenseNotificationSetting::create([
            'reminder_days' => [180, 90, 60, 30],
        ]);

        $this->assertEquals([180, 90, 60, 30], $settings->reminder_days);
    }

    public function test_notification_settings_reject_invalid_reminder_days(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Each reminder_days value must be a positive integer not exceeding 365.');

        LicenseNotificationSetting::create([
            'reminder_days' => [180, 90, -30],
        ]);
    }

    public function test_notification_settings_reject_duplicate_reminder_days(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('reminder_days must not contain duplicate values.');

        LicenseNotificationSetting::create([
            'reminder_days' => [180, 90, 90, 30],
        ]);
    }

    public function test_notification_settings_reject_days_exceeding_365(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        LicenseNotificationSetting::create([
            'reminder_days' => [180, 90, 400],
        ]);
    }

    public function test_license_has_no_admin_approval_fields(): void
    {
        $personnel = Personnel::factory()->create();
        $type = LicenseType::factory()->create();

        $license = ProfessionalLicense::create([
            'personnel_id' => $personnel->id,
            'license_type_id' => $type->id,
            'license_number' => 'LIC-001',
        ]);

        $attributes = $license->getAttributes();

        $this->assertArrayNotHasKey('status', $attributes);
        $this->assertArrayNotHasKey('approved_by', $attributes);
        $this->assertArrayNotHasKey('approved_at', $attributes);
        $this->assertArrayNotHasKey('verified', $attributes);
    }

    public function test_license_supports_soft_delete(): void
    {
        $personnel = Personnel::factory()->create();
        $type = LicenseType::factory()->create();

        $license = ProfessionalLicense::create([
            'personnel_id' => $personnel->id,
            'license_type_id' => $type->id,
            'license_number' => 'LIC-001',
        ]);

        $license->delete();

        $this->assertSoftDeleted($license);
        $this->assertEquals(0, ProfessionalLicense::count());
        $this->assertEquals(1, ProfessionalLicense::withTrashed()->count());
    }

    public function test_license_expiry_service_returns_licenses_due_for_reminder(): void
    {
        LicenseNotificationSetting::create([
            'reminder_days' => [180, 90, 60, 30],
        ]);

        $personnel = Personnel::factory()->create();
        $type = LicenseType::factory()->create();

        ProfessionalLicense::create([
            'personnel_id' => $personnel->id,
            'license_type_id' => $type->id,
            'license_number' => 'LIC-001',
            'expiry_date' => now()->addDays(30),
        ]);

        ProfessionalLicense::create([
            'personnel_id' => $personnel->id,
            'license_type_id' => $type->id,
            'license_number' => 'LIC-002',
            'expiry_date' => now()->addDays(200),
        ]);

        $service = new LicenseExpiryService();
        $dueForReminder = $service->getLicensesDueForReminder();

        $this->assertEquals(1, $dueForReminder->count());
    }

    public function test_license_expiry_service_returns_expiring_licenses(): void
    {
        $personnel = Personnel::factory()->create();
        $type = LicenseType::factory()->create();

        ProfessionalLicense::create([
            'personnel_id' => $personnel->id,
            'license_type_id' => $type->id,
            'license_number' => 'LIC-001',
            'expiry_date' => now()->addDays(20),
        ]);

        ProfessionalLicense::create([
            'personnel_id' => $personnel->id,
            'license_type_id' => $type->id,
            'license_number' => 'LIC-002',
            'expiry_date' => now()->addYears(2),
        ]);

        $service = new LicenseExpiryService();
        $expiring = $service->getExpiringLicenses(30);

        $this->assertEquals(1, $expiring->count());
    }

    public function test_license_expiry_service_returns_expired_licenses(): void
    {
        $personnel = Personnel::factory()->create();
        $type = LicenseType::factory()->create();

        ProfessionalLicense::create([
            'personnel_id' => $personnel->id,
            'license_type_id' => $type->id,
            'license_number' => 'LIC-001',
            'expiry_date' => now()->subDay(),
        ]);

        ProfessionalLicense::create([
            'personnel_id' => $personnel->id,
            'license_type_id' => $type->id,
            'license_number' => 'LIC-002',
            'expiry_date' => now()->addYears(2),
        ]);

        $service = new LicenseExpiryService();
        $expired = $service->getExpiredLicenses();

        $this->assertEquals(1, $expired->count());
    }
}
