<?php

namespace Database\Factories;

use App\Models\DegreeLevel;
use App\Models\EducationRecord;
use App\Models\Personnel;
use Illuminate\Database\Eloquent\Factories\Factory;

class EducationRecordFactory extends Factory
{
    protected $model = EducationRecord::class;

    public function definition(): array
    {
        return [
            'personnel_id' => Personnel::factory(),
            'degree_level_id' => DegreeLevel::factory(),
            'qualification_name' => fake()->randomElement(['ครุศาสตรบัณฑิต', 'ศึกษาศาสตรบัณฑิต', 'วิทยาศาสตรบัณฑิต', 'ศิลปศาสตรบัณฑิต']),
            'institution_name' => fake()->randomElement(['จุฬาลงกรณ์มหาวิทยาลัย', 'มหาวิทยาลัยเชียงใหม่', 'มหาวิทยาลัยขอนแก่น', 'มหาวิทยาลัยศรีนครินทรวิโรฒ']),
            'country' => 'ไทย',
            'graduation_date' => fake()->date(),
            'notes' => fake()->optional()->sentence(),
        ];
    }

    public function withoutCountry(): static
    {
        return $this->state(fn (array $attributes) => [
            'country' => null,
        ]);
    }
}
