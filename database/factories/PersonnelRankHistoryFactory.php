<?php

namespace Database\Factories;

use App\Models\AcademicRank;
use App\Models\Personnel;
use App\Models\PersonnelRankHistory;
use Illuminate\Database\Eloquent\Factories\Factory;

class PersonnelRankHistoryFactory extends Factory
{
    protected $model = PersonnelRankHistory::class;

    public function definition(): array
    {
        return [
            'personnel_id' => Personnel::factory(),
            'academic_rank_id' => AcademicRank::factory(),
            'effective_date' => fake()->date(),
            'notes' => fake()->optional()->sentence(),
        ];
    }
}
