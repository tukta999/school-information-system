<?php

namespace Database\Factories;

use App\Models\OrganizationalUnit;
use Illuminate\Database\Eloquent\Factories\Factory;

class OrganizationalUnitFactory extends Factory
{
    protected $model = OrganizationalUnit::class;

    public function definition(): array
    {
        return [
            'parent_id' => null,
            'code' => fake()->unique()->bothify('UNIT-####'),
            'name_th' => fake()->company(),
            'unit_type' => fake()->randomElement(['subject_group', 'administration_group', 'work_group', 'work']),
            'is_active' => true,
            'sort_order' => 0,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
