<?php

namespace Database\Factories;

use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

class SchoolFactory extends Factory
{
    protected $model = School::class;

    public function definition(): array
    {
        return [
            'school_code' => fake()->unique()->numerify('##########'),
            'name_th'     => 'โรงเรียน'.fake()->words(2, true),
            'name_en'     => fake()->company().' School',
            'short_name'  => fake()->lexify('???'),
            'affiliation' => fake()->randomElement([
                'สำนักงานเขตพื้นที่การศึกษามัธยมศึกษา',
                'สำนักงานเขตพื้นที่การศึกษาประถมศึกษา',
                'สังกัด อปท.',
            ]),
            'phone'       => fake()->phoneNumber(),
            'email'       => fake()->companyEmail(),
            'website'     => fake()->url(),
            'logo_path'   => null,
            'is_active'   => true,
            'is_default'  => false,
        ];
    }

    public function default(): static
    {
        return $this->state(fn (array $attributes) => ['is_default' => true]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => ['is_active' => false]);
    }
}
