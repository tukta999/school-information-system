<?php

namespace Database\Factories;

use App\Models\AcademicYear;
use Illuminate\Database\Eloquent\Factories\Factory;

class AcademicYearFactory extends Factory
{
    protected $model = AcademicYear::class;

    /**
     * ตัวนับแบบ sequence ระดับ process เพื่อการันตีว่า year_ce ไม่ซ้ำกันภายใน test process เดียว
     * (ต่างจาก fake()->numberBetween() ที่สุ่มแบบไม่การันตี unique และอาจชนกันเมื่อสร้างจำนวนมาก)
     */
    private static int $sequence = 0;

    public function definition(): array
    {
        // เริ่มที่ปี ค.ศ. 3000 ซึ่งอยู่ไกลจากช่วงที่ AcademicCalendarSeeder ใช้จริง (2566-ปีปัจจุบัน)
        // แล้วเพิ่มทีละ 1 แบบ deterministic เพื่อไม่ให้ชนกันเองในชุดเทสเดียวกัน
        $yearCe = 3000 + self::$sequence++;
        $yearBe = $yearCe + 543;

        return [
            'year_be' => $yearBe,
            'year_ce' => $yearCe,
            'start_date' => null,
            'end_date' => null,
            'status' => 'setup',
            'notes' => null,
        ];
    }

    public function withDates(string $startDate, string $endDate): static
    {
        return $this->state(fn (array $attributes) => [
            'start_date' => $startDate,
            'end_date' => $endDate,
        ]);
    }

    public function open(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'open',
        ]);
    }

    public function closed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'closed',
            'closed_at' => now(),
        ]);
    }
}
