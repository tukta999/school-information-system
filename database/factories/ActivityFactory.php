<?php

namespace Database\Factories;

use App\Models\AcademicTerm;
use App\Models\Activity;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

class ActivityFactory extends Factory
{
    protected $model = Activity::class;

    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'academic_term_id' => null,
            'code' => fake()->optional()->regexify('[A-Z]{3}-[0-9]{4}'),
            'name' => fake()->sentence(3),
            'start_date' => null,
            'end_date' => null,
            'venue' => fake()->optional()->address(),
            'status' => 'draft',
            'details' => fake()->optional()->paragraph(),
        ];
    }

    public function withTerm(AcademicTerm $term): static
    {
        return $this->state(fn (array $attributes) => [
            'academic_term_id' => $term->id,
        ]);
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
}
