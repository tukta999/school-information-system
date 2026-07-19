<?php

namespace Database\Factories;

use App\Models\ClassGroup;
use App\Models\Subject;
use App\Models\TeachingAssignment;
use App\Models\TeachingLoad;
use Illuminate\Database\Eloquent\Factories\Factory;

class TeachingAssignmentFactory extends Factory
{
    protected $model = TeachingAssignment::class;

    public function definition(): array
    {
        $subject = Subject::factory()->create();
        $teachingLoad = TeachingLoad::factory()->create();

        return [
            'teaching_load_id' => $teachingLoad->id,
            'subject_id' => $subject->id,
            'subject_code' => $subject->code,
            'subject_name' => $subject->name_th,
            'class_group_id' => ClassGroup::factory()->create([
                'academic_year_id' => $teachingLoad->academicTerm->academic_year_id,
            ]),
            'periods_per_week' => fake()->numberBetween(1, 10),
            'minutes_per_period' => 50,
            'notes' => null,
        ];
    }
}
