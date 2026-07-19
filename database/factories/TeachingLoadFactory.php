<?php

namespace Database\Factories;

use App\Models\AcademicTerm;
use App\Models\Personnel;
use App\Models\TeachingLoad;
use Illuminate\Database\Eloquent\Factories\Factory;

class TeachingLoadFactory extends Factory
{
    protected $model = TeachingLoad::class;

    public function definition(): array
    {
        return [
            'personnel_id' => Personnel::factory(),
            'academic_term_id' => AcademicTerm::factory(),
            'status' => TeachingLoad::STATUS_DRAFT,
            'submitted_at' => null,
            'submitted_by' => null,
            'reviewed_at' => null,
            'reviewed_by' => null,
            'rejection_reason' => null,
        ];
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => TeachingLoad::STATUS_PENDING,
            'submitted_at' => now(),
        ]);
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => TeachingLoad::STATUS_APPROVED,
            'submitted_at' => now()->subDay(),
            'reviewed_at' => now(),
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => TeachingLoad::STATUS_REJECTED,
            'submitted_at' => now()->subDay(),
            'reviewed_at' => now(),
            'rejection_reason' => fake()->sentence(6),
        ]);
    }
}
