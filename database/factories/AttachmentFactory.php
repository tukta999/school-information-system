<?php

namespace Database\Factories;

use App\Models\Attachment;
use App\Models\File;
use Illuminate\Database\Eloquent\Factories\Factory;

class AttachmentFactory extends Factory
{
    protected $model = Attachment::class;

    public function definition(): array
    {
        return [
            'file_id' => File::factory(),
            'attachable_type' => null,
            'attachable_id' => null,
            'category' => fake()->randomElement(['image', 'document', 'video']),
            'sort_order' => 0,
            'is_cover' => false,
            'is_public' => false,
            'title' => fake()->optional()->sentence(3),
        ];
    }

    public function image(): static
    {
        return $this->state(fn (array $attributes) => [
            'category' => 'image',
        ]);
    }

    public function document(): static
    {
        return $this->state(fn (array $attributes) => [
            'category' => 'document',
        ]);
    }

    public function video(): static
    {
        return $this->state(fn (array $attributes) => [
            'category' => 'video',
        ]);
    }

    public function cover(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_cover' => true,
            'category' => 'image',
        ]);
    }

    public function public(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_public' => true,
        ]);
    }
}
