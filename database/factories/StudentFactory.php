<?php

namespace Database\Factories;

use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

class StudentFactory extends Factory
{
    protected $model = Student::class;

    public function definition(): array
    {
        return [
            'student_code' => fake()->unique()->numerify('#########'),
            'prefix' => fake()->randomElement(['เด็กชาย', 'เด็กหญิง', 'นาย', 'นางสาว']),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'status' => Student::STATUS_ACTIVE,
        ];
    }

    public function graduated(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Student::STATUS_GRADUATED,
        ]);
    }

    public function transferred(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Student::STATUS_TRANSFERRED,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Student::STATUS_INACTIVE,
        ]);
    }
}
