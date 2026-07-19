<?php

namespace Database\Factories;

use App\Models\Personnel;
use App\Models\SpecialDuty;
use App\Models\SpecialDutyAssignment;
use Illuminate\Database\Eloquent\Factories\Factory;

class SpecialDutyAssignmentFactory extends Factory
{
    protected $model = SpecialDutyAssignment::class;

    public function definition(): array
    {
        return [
            'special_duty_id' => SpecialDuty::factory(),
            'personnel_id' => Personnel::factory(),
            'duty_role' => null,
        ];
    }
}
