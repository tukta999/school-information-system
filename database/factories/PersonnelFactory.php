<?php

namespace Database\Factories;

use App\Models\EmploymentType;
use App\Models\Personnel;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class PersonnelFactory extends Factory
{
    protected $model = Personnel::class;

    public function definition(): array
    {
        return [
            'user_id' => null,
            'employment_type_id' => EmploymentType::factory(),
            'staff_code' => fake()->unique()->numerify('STAFF-#####'),
            'prefix' => fake()->randomElement(['นาย', 'นาง', 'นางสาว']),
            'first_name_th' => fake()->firstName(),
            'last_name_th' => fake()->lastName(),
            'first_name_en' => null,
            'last_name_en' => null,
            'birth_date' => fake()->date(),
            'gender' => fake()->randomElement(['male', 'female']),
            'phone' => fake()->phoneNumber(),
            'official_email' => fake()->unique()->safeEmail(),
            'government_service_start_date' => fake()->date(),
            'school_start_date' => fake()->date(),
            'status' => 'active',
            'employment_status' => Personnel::EMPLOYMENT_STATUS_NORMAL,
            'is_foreign_teacher' => false,
        ];
    }

    public function withUser(): static
    {
        return $this->state(fn (array $attributes) => [
            'user_id' => User::factory(),
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'inactive',
        ]);
    }
}
