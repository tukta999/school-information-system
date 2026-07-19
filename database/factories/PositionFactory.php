<?php

namespace Database\Factories;

use App\Models\Position;
use Illuminate\Database\Eloquent\Factories\Factory;

class PositionFactory extends Factory
{
    protected $model = Position::class;

    public function definition(): array
    {
        return [
            'code' => fake()->unique()->numerify('POS-####'),
            'name_th' => fake()->randomElement(['ครู', 'รองผู้อำนวยการ', 'ผู้อำนวยการ', 'ครูชำนาญการ', 'ครูชำนาญการพิเศษ']),
            'position_type' => fake()->randomElement(['teacher', 'administrator', 'support_staff']),
            'is_management' => fake()->boolean(20),
            'is_active' => true,
            'sort_order' => fake()->numberBetween(0, 100),
        ];
    }

    public function management(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_management' => true,
            'position_type' => 'administrator',
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
