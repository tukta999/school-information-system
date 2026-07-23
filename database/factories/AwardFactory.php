<?php

namespace Database\Factories;

use App\Models\AcademicYear;
use App\Models\Award;
use Illuminate\Database\Eloquent\Factories\Factory;

class AwardFactory extends Factory
{
    protected $model = Award::class;

    public function definition(): array
    {
        return [
            'academic_year_id' => AcademicYear::factory(),
            'award_type' => Award::TYPE_STUDENT,
            'title' => fake()->sentence(4),
            'category' => null,
            'competition_name' => fake()->words(3, true),
            'award_level' => Award::LEVEL_SCHOOL,
            'award_level_other' => null,
            'result' => fake()->randomElement(['ชนะเลิศ', 'รองชนะเลิศอันดับ 1', 'เหรียญทอง']),
            'organizer' => fake()->company(),
            'award_date' => fake()->date(),
            'venue' => null,
            'school_name_snapshot' => null,
            'organizational_unit_id' => null,
            'project_id' => null,
            'activity_id' => null,
            'official_order_id' => null,
            'description' => null,
            'notes' => null,
            'status' => Award::STATUS_PUBLISHED,
            'published_at' => now(),
        ];
    }

    public function student(): static
    {
        return $this->state(fn (array $attributes) => [
            'award_type' => Award::TYPE_STUDENT,
            'status' => Award::STATUS_PUBLISHED,
            'published_at' => now(),
            'school_name_snapshot' => null,
        ]);
    }

    public function school(): static
    {
        return $this->state(fn (array $attributes) => [
            'award_type' => Award::TYPE_SCHOOL,
            'status' => Award::STATUS_APPROVED,
            'published_at' => null,
            'approved_at' => now(),
            'school_name_snapshot' => fake()->company().' School',
        ]);
    }

    public function draft(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Award::STATUS_DRAFT,
        ]);
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Award::STATUS_PENDING,
            'submitted_at' => now(),
        ]);
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Award::STATUS_APPROVED,
            'submitted_at' => now(),
            'approved_at' => now(),
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Award::STATUS_REJECTED,
            'submitted_at' => now(),
            'rejected_at' => now(),
            'rejection_reason' => fake()->sentence(),
        ]);
    }
}
