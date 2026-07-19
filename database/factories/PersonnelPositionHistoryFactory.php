<?php

namespace Database\Factories;

use App\Models\Personnel;
use App\Models\PersonnelPositionHistory;
use App\Models\Position;
use Illuminate\Database\Eloquent\Factories\Factory;

class PersonnelPositionHistoryFactory extends Factory
{
    protected $model = PersonnelPositionHistory::class;

    public function definition(): array
    {
        return [
            'personnel_id' => Personnel::factory(),
            'position_id' => Position::factory(),
            'position_number' => fake()->optional()->numerify('ตำแหน่งที่ ####'),
            'start_date' => fake()->date(),
            'end_date' => null,
            'notes' => fake()->optional()->sentence(),
        ];
    }

    public function ended(): static
    {
        return $this->state(function (array $attributes) {
            $startDate = $attributes['start_date'] ?? now()->subYear();
            return [
                'end_date' => fake()->dateTimeBetween($startDate, 'now')->format('Y-m-d'),
            ];
        });
    }
}
