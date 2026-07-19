<?php

namespace Database\Factories;

use App\Models\StudentImportBatch;
use App\Models\StudentImportRow;
use Illuminate\Database\Eloquent\Factories\Factory;

class StudentImportRowFactory extends Factory
{
    protected $model = StudentImportRow::class;

    public function definition(): array
    {
        return [
            'student_import_batch_id' => StudentImportBatch::factory(),
            'row_number' => fake()->unique()->numberBetween(1, 10000),
            'raw_data' => [
                'student_code' => fake()->unique()->numerify('#########'),
                'prefix' => 'เด็กชาย',
                'first_name' => fake()->firstName(),
                'last_name' => fake()->lastName(),
                'grade_level' => fake()->numberBetween(1, 6),
                'room_number' => fake()->numberBetween(1, 10),
                'student_number' => fake()->numberBetween(1, 40),
                'status' => 'active',
            ],
            'normalized_data' => null,
            'status' => StudentImportRow::STATUS_VALID,
            'errors' => null,
        ];
    }

    public function invalid(array $errors = ['student_code is required']): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => StudentImportRow::STATUS_INVALID,
            'errors' => $errors,
        ]);
    }

    public function imported(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => StudentImportRow::STATUS_IMPORTED,
        ]);
    }
}
