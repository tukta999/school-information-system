<?php

namespace Database\Factories;

use App\Models\AcademicYear;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProjectFactory extends Factory
{
    protected $model = Project::class;

    public function definition(): array
    {
        return [
            'academic_year_id' => AcademicYear::factory(),
            'code' => 'PRJ-' . fake()->unique()->numberBetween(1000, 9999),
            'name' => fake()->sentence(4),
            'start_date' => null,
            'end_date' => null,
            'status' => 'draft',
            'details' => fake()->optional()->paragraph(),
        ];
    }

    public function withDates(string $startDate, string $endDate): static
    {
        return $this->state(fn (array $attributes) => [
            'start_date' => $startDate,
            'end_date' => $endDate,
        ]);
    }

    public function active(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'active',
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'completed',
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'cancelled',
        ]);
    }
}
