<?php

namespace Database\Factories;

use App\Models\Award;
use App\Models\AwardPersonnel;
use App\Models\Personnel;
use Illuminate\Database\Eloquent\Factories\Factory;

class AwardPersonnelFactory extends Factory
{
    protected $model = AwardPersonnel::class;

    public function definition(): array
    {
        return [
            'award_id' => Award::factory(),
            'personnel_id' => Personnel::factory(),
            'duty_role' => null,
            'prefix' => null,
            'first_name' => null,
            'last_name' => null,
        ];
    }
}
