<?php

namespace Database\Factories;

use App\Models\OrganizationalUnit;
use App\Models\Personnel;
use App\Models\PersonnelUnitAssignment;
use Illuminate\Database\Eloquent\Factories\Factory;

class PersonnelUnitAssignmentFactory extends Factory
{
    protected $model = PersonnelUnitAssignment::class;

    public function definition(): array
    {
        return [
            'personnel_id' => Personnel::factory(),
            'organizational_unit_id' => OrganizationalUnit::factory(),
            'is_primary' => false,
            'start_date' => now()->subDays(30),
            'end_date' => null,
        ];
    }

    public function primary(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_primary' => true,
        ]);
    }

    public function ended(): static
    {
        return $this->state(fn (array $attributes) => [
            'end_date' => now()->subDays(1),
        ]);
    }
}
