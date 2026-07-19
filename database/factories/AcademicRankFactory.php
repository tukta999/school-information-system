<?php

namespace Database\Factories;

use App\Models\AcademicRank;
use Illuminate\Database\Eloquent\Factories\Factory;

class AcademicRankFactory extends Factory
{
    protected $model = AcademicRank::class;

    public function definition(): array
    {
        return [
            'code' => fake()->unique()->numerify('RANK-####'),
            'name_th' => fake()->randomElement(['ครูผู้ช่วย', 'ครู คศ.1', 'ครู คศ.2', 'ครู คศ.3', 'ครูเชี่ยวชาญ']),
            'rank_order' => fake()->numberBetween(0, 100),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
