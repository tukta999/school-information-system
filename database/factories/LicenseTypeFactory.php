<?php

namespace Database\Factories;

use App\Models\LicenseType;
use Illuminate\Database\Eloquent\Factories\Factory;

class LicenseTypeFactory extends Factory
{
    protected $model = LicenseType::class;

    public function definition(): array
    {
        return [
            'code' => fake()->unique()->numerify('LIC-####'),
            'name_th' => fake()->randomElement(['ใบอนุญาตประกอบวิชาชีพครู', 'ใบอนุญาตผู้บริหารสถานศึกษา', 'ใบอนุญาตผู้บริหารการศึกษา']),
            'is_active' => true,
            'sort_order' => fake()->numberBetween(0, 100),
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
