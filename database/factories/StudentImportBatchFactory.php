<?php

namespace Database\Factories;

use App\Models\AcademicYear;
use App\Models\StudentImportBatch;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class StudentImportBatchFactory extends Factory
{
    protected $model = StudentImportBatch::class;

    public function definition(): array
    {
        return [
            'academic_year_id' => AcademicYear::factory(),
            'import_mode' => StudentImportBatch::MODE_UPSERT,
            'original_filename' => 'students.xlsx',
            'stored_path' => 'student-imports/'.Str::uuid().'.xlsx',
            'checksum_sha256' => hash('sha256', Str::random(20)),
            'file_size_bytes' => fake()->numberBetween(1024, 1024 * 1024),
            'status' => StudentImportBatch::STATUS_UPLOADED,
            'uploaded_by' => User::factory(),
        ];
    }

    public function ready(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => StudentImportBatch::STATUS_READY,
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => StudentImportBatch::STATUS_COMPLETED,
            'confirmed_at' => now(),
            'completed_at' => now(),
        ]);
    }

    public function failed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => StudentImportBatch::STATUS_FAILED,
            'failure_message' => 'Import failed: see row-level errors.',
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => StudentImportBatch::STATUS_CANCELLED,
        ]);
    }
}
