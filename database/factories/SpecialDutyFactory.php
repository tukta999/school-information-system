<?php

namespace Database\Factories;

use App\Models\AcademicTerm;
use App\Models\OrganizationalUnit;
use App\Models\SpecialDuty;
use Illuminate\Database\Eloquent\Factories\Factory;

class SpecialDutyFactory extends Factory
{
    protected $model = SpecialDuty::class;

    public function definition(): array
    {
        return [
            'academic_term_id' => AcademicTerm::factory(),
            'name' => fake()->words(3, true),
            'organizational_unit_id' => OrganizationalUnit::factory(),
            'project_id' => null,
            'activity_id' => null,
            'official_order_id' => null,
        ];
    }
}
