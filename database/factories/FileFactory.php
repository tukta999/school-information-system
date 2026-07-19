<?php

namespace Database\Factories;

use App\Models\File;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class FileFactory extends Factory
{
    protected $model = File::class;

    public function definition(): array
    {
        $extension = fake()->randomElement(['jpg', 'png', 'pdf', 'docx']);
        $mimeType = match ($extension) {
            'jpg' => 'image/jpeg',
            'png' => 'image/png',
            'pdf' => 'application/pdf',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        };

        return [
            'uuid' => Str::uuid()->toString(),
            'disk' => 'local',
            'path' => 'uploads/test/' . Str::uuid() . '.' . $extension,
            'thumbnail_path' => null,
            'original_name' => fake()->word() . '.' . $extension,
            'extension' => $extension,
            'mime_type' => $mimeType,
            'size_bytes' => fake()->numberBetween(1024, 5242880),
            'checksum_sha256' => hash('sha256', fake()->text()),
            'uploaded_by' => null,
        ];
    }

    public function image(): static
    {
        return $this->state(fn (array $attributes) => [
            'extension' => 'jpg',
            'mime_type' => 'image/jpeg',
            'original_name' => fake()->word() . '.jpg',
        ]);
    }

    public function pdf(): static
    {
        return $this->state(fn (array $attributes) => [
            'extension' => 'pdf',
            'mime_type' => 'application/pdf',
            'original_name' => fake()->word() . '.pdf',
        ]);
    }

    public function uploadedBy(User $user): static
    {
        return $this->state(fn (array $attributes) => [
            'uploaded_by' => $user->id,
        ]);
    }
}
