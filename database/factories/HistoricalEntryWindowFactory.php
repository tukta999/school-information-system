<?php

namespace Database\Factories;

use App\Models\AcademicYear;
use App\Models\HistoricalEntryWindow;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class HistoricalEntryWindowFactory extends Factory
{
    protected $model = HistoricalEntryWindow::class;

    public function definition(): array
    {
        return [
            'academic_year_id' => AcademicYear::factory()->closed(),
            'academic_term_id' => null,
            'scope_type' => HistoricalEntryWindow::SCOPE_ALL,
            'opens_at' => now()->subDay(),
            'entry_closes_at' => now()->addDays(7),
            'review_closes_at' => now()->addDays(14),
            'reason' => fake()->sentence(8),
            'created_by' => User::factory(),
            'cancelled_at' => null,
            'cancelled_by' => null,
            'cancellation_reason' => null,
        ];
    }

    public function scheduled(): static
    {
        return $this->state(fn (array $attributes) => [
            'opens_at' => now()->addDays(3),
            'entry_closes_at' => now()->addDays(10),
            'review_closes_at' => now()->addDays(17),
        ]);
    }

    public function entryClosed(): static
    {
        return $this->state(fn (array $attributes) => [
            'opens_at' => now()->subDays(10),
            'entry_closes_at' => now()->subDay(),
            'review_closes_at' => now()->addDays(7),
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'opens_at' => now()->subDays(20),
            'entry_closes_at' => now()->subDays(10),
            'review_closes_at' => now()->subDay(),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'cancelled_at' => now(),
            'cancelled_by' => User::factory(),
            'cancellation_reason' => fake()->sentence(6),
        ]);
    }

    public function scopeUnits(): static
    {
        return $this->state(fn (array $attributes) => [
            'scope_type' => HistoricalEntryWindow::SCOPE_UNITS,
        ]);
    }

    public function scopePersonnel(): static
    {
        return $this->state(fn (array $attributes) => [
            'scope_type' => HistoricalEntryWindow::SCOPE_PERSONNEL,
        ]);
    }
}
