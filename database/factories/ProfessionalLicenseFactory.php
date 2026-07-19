<?php

namespace Database\Factories;

use App\Models\LicenseType;
use App\Models\Personnel;
use App\Models\ProfessionalLicense;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProfessionalLicenseFactory extends Factory
{
    protected $model = ProfessionalLicense::class;

    public function definition(): array
    {
        return [
            'personnel_id' => Personnel::factory(),
            'license_type_id' => LicenseType::factory(),
            'license_number' => fake()->numerify('LIC-######'),
            'issued_date' => fake()->date(),
            'expiry_date' => fake()->dateTimeBetween('now', '+5 years')->format('Y-m-d'),
            'issuing_authority' => fake()->randomElement(['คุรุสภา', 'กระทรวงศึกษาธิการ', 'สำนักงานคณะกรรมการการอาชีวศึกษา']),
        ];
    }

    public function expired(): static
    {
        return $this->state(fn (array $attributes) => [
            'expiry_date' => fake()->dateTimeBetween('-2 years', '-1 day')->format('Y-m-d'),
        ]);
    }

    public function expiringSoon(): static
    {
        return $this->state(fn (array $attributes) => [
            'expiry_date' => fake()->dateTimeBetween('now', '+60 days')->format('Y-m-d'),
        ]);
    }

    public function noExpiry(): static
    {
        return $this->state(fn (array $attributes) => [
            'expiry_date' => null,
        ]);
    }
}
