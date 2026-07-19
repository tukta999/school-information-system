<?php

namespace Database\Factories;

use App\Models\Award;
use App\Models\AwardStudentRecipient;
use App\Models\StudentEnrollment;
use Illuminate\Database\Eloquent\Factories\Factory;

class AwardStudentRecipientFactory extends Factory
{
    protected $model = AwardStudentRecipient::class;

    public function definition(): array
    {
        $enrollment = StudentEnrollment::factory()->create();

        return [
            'award_id' => Award::factory()->state(['academic_year_id' => $enrollment->academic_year_id]),
            'student_enrollment_id' => $enrollment->id,
            'student_code' => $enrollment->student->student_code,
            'prefix' => $enrollment->prefix_snapshot,
            'first_name' => $enrollment->first_name_snapshot,
            'last_name' => $enrollment->last_name_snapshot,
            'class_code' => $enrollment->classGroup->class_code,
            'student_number' => $enrollment->student_number,
        ];
    }
}
