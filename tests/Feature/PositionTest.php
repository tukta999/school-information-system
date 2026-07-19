<?php

namespace Tests\Feature;

use App\Models\Personnel;
use App\Models\PersonnelPositionHistory;
use App\Models\Position;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PositionTest extends TestCase
{
    use RefreshDatabase;

    public function test_personnel_can_have_position_history(): void
    {
        $personnel = Personnel::factory()->create();
        $position = Position::factory()->create(['name_th' => 'ครู']);

        $history = PersonnelPositionHistory::create([
            'personnel_id' => $personnel->id,
            'position_id' => $position->id,
            'position_number' => 'ตำแหน่งที่ 1234',
            'start_date' => now()->subYear(),
        ]);

        $this->assertTrue($history->exists);
        $this->assertEquals($position->id, $history->position->id);
    }

    public function test_current_position_is_calculated_from_date_range(): void
    {
        $personnel = Personnel::factory()->create();
        $position1 = Position::factory()->create(['name_th' => 'ครู']);
        $position2 = Position::factory()->create(['name_th' => 'รองผู้อำนวยการ']);

        PersonnelPositionHistory::create([
            'personnel_id' => $personnel->id,
            'position_id' => $position1->id,
            'start_date' => now()->subYears(2),
            'end_date' => now()->subYear(),
        ]);

        PersonnelPositionHistory::create([
            'personnel_id' => $personnel->id,
            'position_id' => $position2->id,
            'start_date' => now()->subMonths(6),
        ]);

        $currentPosition = $personnel->currentPosition;

        $this->assertNotNull($currentPosition);
        $this->assertEquals($position2->id, $currentPosition->position_id);
    }

    public function test_overlapping_position_dates_are_prevented(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Overlapping position history detected for this personnel.');

        $personnel = Personnel::factory()->create();
        $position = Position::factory()->create();

        PersonnelPositionHistory::create([
            'personnel_id' => $personnel->id,
            'position_id' => $position->id,
            'start_date' => now(),
            'end_date' => now()->addMonths(6),
        ]);

        PersonnelPositionHistory::create([
            'personnel_id' => $personnel->id,
            'position_id' => $position->id,
            'start_date' => now()->addMonths(3),
            'end_date' => now()->addMonths(9),
        ]);
    }

    public function test_end_date_cannot_be_before_start_date(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('End date must not be before start date.');

        $personnel = Personnel::factory()->create();
        $position = Position::factory()->create();

        PersonnelPositionHistory::create([
            'personnel_id' => $personnel->id,
            'position_id' => $position->id,
            'start_date' => now(),
            'end_date' => now()->subDay(),
        ]);
    }

    public function test_position_number_can_change_with_history(): void
    {
        $personnel = Personnel::factory()->create();
        $position = Position::factory()->create();

        $history1 = PersonnelPositionHistory::create([
            'personnel_id' => $personnel->id,
            'position_id' => $position->id,
            'position_number' => 'ตำแหน่งที่ 1001',
            'start_date' => now()->subYears(2),
            'end_date' => now()->subYear(),
        ]);

        $history2 = PersonnelPositionHistory::create([
            'personnel_id' => $personnel->id,
            'position_id' => $position->id,
            'position_number' => 'ตำแหน่งที่ 2002',
            'start_date' => now()->subMonths(6),
        ]);

        $this->assertEquals('ตำแหน่งที่ 1001', $history1->position_number);
        $this->assertEquals('ตำแหน่งที่ 2002', $history2->position_number);
    }

    public function test_position_number_is_in_history_not_personnel(): void
    {
        $personnel = Personnel::factory()->create();

        $personnelAttributes = $personnel->getAttributes();

        $this->assertArrayNotHasKey('position_number', $personnelAttributes);
    }

    public function test_position_history_is_preserved(): void
    {
        $personnel = Personnel::factory()->create();
        $position1 = Position::factory()->create();
        $position2 = Position::factory()->create();

        $oldHistory = PersonnelPositionHistory::create([
            'personnel_id' => $personnel->id,
            'position_id' => $position1->id,
            'start_date' => now()->subYears(2),
            'end_date' => now()->subYear(),
        ]);

        $newHistory = PersonnelPositionHistory::create([
            'personnel_id' => $personnel->id,
            'position_id' => $position2->id,
            'start_date' => now()->subMonths(6),
        ]);

        $this->assertTrue($oldHistory->exists);
        $this->assertTrue($newHistory->exists);
        $this->assertEquals(2, PersonnelPositionHistory::count());
    }

    public function test_personnel_can_have_one_current_position_only(): void
    {
        $personnel = Personnel::factory()->create();
        $position = Position::factory()->create();

        PersonnelPositionHistory::create([
            'personnel_id' => $personnel->id,
            'position_id' => $position->id,
            'start_date' => now()->subMonths(6),
        ]);

        $currentPositions = PersonnelPositionHistory::where('personnel_id', $personnel->id)
            ->whereNull('end_date')
            ->orWhere('end_date', '>', now())
            ->where('start_date', '<=', now())
            ->count();

        $this->assertEquals(1, $currentPositions);
    }

    public function test_non_overlapping_positions_are_allowed(): void
    {
        $personnel = Personnel::factory()->create();
        $position1 = Position::factory()->create();
        $position2 = Position::factory()->create();

        $history1 = PersonnelPositionHistory::create([
            'personnel_id' => $personnel->id,
            'position_id' => $position1->id,
            'start_date' => now()->subYears(2),
            'end_date' => now()->subYear(),
        ]);

        $history2 = PersonnelPositionHistory::create([
            'personnel_id' => $personnel->id,
            'position_id' => $position2->id,
            'start_date' => now()->subMonths(6),
        ]);

        $this->assertTrue($history1->exists);
        $this->assertTrue($history2->exists);
    }
}
