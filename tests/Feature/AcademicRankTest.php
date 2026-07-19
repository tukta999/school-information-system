<?php

namespace Tests\Feature;

use App\Models\AcademicRank;
use App\Models\Personnel;
use App\Models\PersonnelRankHistory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AcademicRankTest extends TestCase
{
    use RefreshDatabase;

    public function test_personnel_can_have_rank_history(): void
    {
        $personnel = Personnel::factory()->create();
        $rank = AcademicRank::factory()->create(['name_th' => 'ครูผู้ช่วย']);

        $history = PersonnelRankHistory::create([
            'personnel_id' => $personnel->id,
            'academic_rank_id' => $rank->id,
            'effective_date' => now()->subYear(),
            'notes' => 'Initial rank',
        ]);

        $this->assertTrue($history->exists);
        $this->assertEquals($rank->id, $history->academicRank->id);
    }

    public function test_current_academic_rank_is_latest_effective(): void
    {
        $personnel = Personnel::factory()->create();
        $rank1 = AcademicRank::factory()->create(['name_th' => 'ครูผู้ช่วย', 'rank_order' => 1]);
        $rank2 = AcademicRank::factory()->create(['name_th' => 'ครู คศ.1', 'rank_order' => 2]);

        PersonnelRankHistory::create([
            'personnel_id' => $personnel->id,
            'academic_rank_id' => $rank1->id,
            'effective_date' => now()->subYears(2),
        ]);

        PersonnelRankHistory::create([
            'personnel_id' => $personnel->id,
            'academic_rank_id' => $rank2->id,
            'effective_date' => now()->subYear(),
        ]);

        $currentRank = $personnel->currentAcademicRank;

        $this->assertNotNull($currentRank);
        $this->assertEquals($rank2->id, $currentRank->academic_rank_id);
    }

    public function test_future_rank_is_not_current(): void
    {
        $personnel = Personnel::factory()->create();
        $rank1 = AcademicRank::factory()->create(['name_th' => 'ครูผู้ช่วย']);
        $rank2 = AcademicRank::factory()->create(['name_th' => 'ครู คศ.1']);

        PersonnelRankHistory::create([
            'personnel_id' => $personnel->id,
            'academic_rank_id' => $rank1->id,
            'effective_date' => now()->subYear(),
        ]);

        PersonnelRankHistory::create([
            'personnel_id' => $personnel->id,
            'academic_rank_id' => $rank2->id,
            'effective_date' => now()->addMonth(),
        ]);

        $currentRank = $personnel->currentAcademicRank;

        $this->assertEquals($rank1->id, $currentRank->academic_rank_id);
    }

    public function test_rank_history_prevents_duplicate_combination(): void
    {
        $this->expectException(\Illuminate\Database\UniqueConstraintViolationException::class);

        $personnel = Personnel::factory()->create();
        $rank = AcademicRank::factory()->create();
        $effectiveDate = now()->subYear();

        PersonnelRankHistory::create([
            'personnel_id' => $personnel->id,
            'academic_rank_id' => $rank->id,
            'effective_date' => $effectiveDate,
        ]);

        PersonnelRankHistory::create([
            'personnel_id' => $personnel->id,
            'academic_rank_id' => $rank->id,
            'effective_date' => $effectiveDate,
        ]);
    }

    public function test_rank_history_does_not_have_salary_columns(): void
    {
        $personnel = Personnel::factory()->create();
        $rank = AcademicRank::factory()->create();

        $history = PersonnelRankHistory::create([
            'personnel_id' => $personnel->id,
            'academic_rank_id' => $rank->id,
            'effective_date' => now(),
        ]);

        $attributes = $history->getAttributes();

        $this->assertArrayNotHasKey('old_salary', $attributes);
        $this->assertArrayNotHasKey('new_salary', $attributes);
        $this->assertArrayNotHasKey('salary_increase', $attributes);
        $this->assertArrayNotHasKey('percentage', $attributes);
    }

    public function test_personnel_can_have_multiple_rank_changes(): void
    {
        $personnel = Personnel::factory()->create();
        $rank1 = AcademicRank::factory()->create();
        $rank2 = AcademicRank::factory()->create();
        $rank3 = AcademicRank::factory()->create();

        PersonnelRankHistory::create([
            'personnel_id' => $personnel->id,
            'academic_rank_id' => $rank1->id,
            'effective_date' => now()->subYears(3),
        ]);

        PersonnelRankHistory::create([
            'personnel_id' => $personnel->id,
            'academic_rank_id' => $rank2->id,
            'effective_date' => now()->subYears(2),
        ]);

        PersonnelRankHistory::create([
            'personnel_id' => $personnel->id,
            'academic_rank_id' => $rank3->id,
            'effective_date' => now()->subYear(),
        ]);

        $this->assertEquals(3, $personnel->rankHistories()->count());
    }

    public function test_rank_history_preserves_all_records(): void
    {
        $personnel = Personnel::factory()->create();
        $rank1 = AcademicRank::factory()->create();
        $rank2 = AcademicRank::factory()->create();

        $oldHistory = PersonnelRankHistory::create([
            'personnel_id' => $personnel->id,
            'academic_rank_id' => $rank1->id,
            'effective_date' => now()->subYears(2),
        ]);

        $newHistory = PersonnelRankHistory::create([
            'personnel_id' => $personnel->id,
            'academic_rank_id' => $rank2->id,
            'effective_date' => now()->subYear(),
        ]);

        $this->assertTrue($oldHistory->exists);
        $this->assertTrue($newHistory->exists);
        $this->assertEquals(2, PersonnelRankHistory::count());
    }
}
