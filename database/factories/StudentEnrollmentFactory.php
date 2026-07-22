<?php

namespace Database\Factories;

use App\Models\ClassGroup;
use App\Models\Student;
use App\Models\StudentEnrollment;
use Illuminate\Database\Eloquent\Factories\Factory;

class StudentEnrollmentFactory extends Factory
{
    protected $model = StudentEnrollment::class;

    public function definition(): array
    {
        $student = Student::factory()->create();
        $classGroup = ClassGroup::factory()->create();

        return [
            'student_id' => $student->id,
            'academic_year_id' => $classGroup->academic_year_id,
            'class_group_id' => $classGroup->id,
            'student_number' => fake()->unique()->numberBetween(1, 60),
            'status' => StudentEnrollment::STATUS_ENROLLED,
            'prefix_snapshot' => $student->prefix,
            'gender_snapshot' => $student->gender,
            'first_name_snapshot' => $student->first_name,
            'last_name_snapshot' => $student->last_name,
        ];
    }

    public function withClassGroupInYear(ClassGroup $classGroup): static
    {
        return $this->state(fn (array $attributes) => [
            'academic_year_id' => $classGroup->academic_year_id,
            'class_group_id' => $classGroup->id,
        ]);
    }
}
