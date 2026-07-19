<?php

namespace Database\Factories;

use App\Models\DegreeLevel;
use Illuminate\Database\Eloquent\Factories\Factory;

class DegreeLevelFactory extends Factory
{
    protected $model = DegreeLevel::class;

    public function definition(): array
    {
        return [
            'code' => fake()->unique()->numerify('DEG-####'),
            'name_th' => fake()->randomElement(['ปริญญาตรี', 'ปริญญาโท', 'ปริญญาเอก', 'ประกาศนียบัตร']),
            'sort_order' => fake()->numberBetween(0, 100),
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
