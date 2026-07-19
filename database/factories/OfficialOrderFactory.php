<?php

namespace Database\Factories;

use App\Models\AcademicYear;
use App\Models\OfficialOrder;
use Illuminate\Database\Eloquent\Factories\Factory;

class OfficialOrderFactory extends Factory
{
    protected $model = OfficialOrder::class;

    public function definition(): array
    {
        return [
            'academic_year_id' => AcademicYear::factory(),
            'academic_term_id' => null,
            'order_number' => fake()->unique()->numerify('คำสั่งที่ ###/####'),
            'title' => fake()->sentence(6),
            'order_type' => fake()->randomElement(OfficialOrder::ALLOWED_ORDER_TYPES),
            'issued_date' => fake()->date(),
            'issuer_name' => fake()->optional()->name(),
            'status' => 'active',
            'details' => fake()->optional()->paragraph(),
        ];
    }

    public function appointment(): static
    {
        return $this->state(fn (array $attributes) => [
            'order_type' => 'appointment',
        ]);
    }

    public function assignment(): static
    {
        return $this->state(fn (array $attributes) => [
            'order_type' => 'assignment',
        ]);
    }

    public function academicRank(): static
    {
        return $this->state(fn (array $attributes) => [
            'order_type' => 'academic_rank',
        ]);
    }

    public function generalSchool(): static
    {
        return $this->state(fn (array $attributes) => [
            'order_type' => 'general_school',
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'cancelled',
        ]);
    }
}
