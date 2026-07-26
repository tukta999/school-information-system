<?php

namespace Tests\Feature\Awards;

use App\Models\AcademicYear;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class RetireNetworkAwardLevelMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_migration_converts_legacy_network_levels_and_can_reverse_them(): void
    {
        $year = AcademicYear::factory()->create();
        $timestamp = '2026-07-01 08:30:00';

        $networkAwardId = DB::table('awards')->insertGetId([
            'uuid' => (string) Str::uuid(),
            'academic_year_id' => $year->id,
            'award_type' => 'student',
            'title' => 'รางวัลเครือข่ายเดิม',
            'award_level' => 'network',
            'award_date' => '2026-06-15',
            'status' => 'published',
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ]);
        $otherAwardId = DB::table('awards')->insertGetId([
            'uuid' => (string) Str::uuid(),
            'academic_year_id' => $year->id,
            'award_type' => 'student',
            'title' => 'รางวัลระดับอื่นเดิม',
            'award_level' => 'other',
            'award_level_other' => 'ระดับสหวิทยาเขต',
            'award_date' => '2026-06-16',
            'status' => 'published',
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ]);

        $migration = require database_path('migrations/2026_07_26_000004_retire_network_award_level.php');
        $migration->up();

        $this->assertDatabaseHas('awards', [
            'id' => $networkAwardId,
            'award_level' => 'other',
            'award_level_other' => 'อื่น ๆ (ข้อมูลเดิม)',
            'updated_at' => $timestamp,
        ]);
        $this->assertDatabaseHas('awards', [
            'id' => $otherAwardId,
            'award_level' => 'other',
            'award_level_other' => 'ระดับสหวิทยาเขต',
        ]);

        $migration->down();

        $this->assertDatabaseHas('awards', [
            'id' => $networkAwardId,
            'award_level' => 'network',
            'award_level_other' => null,
            'updated_at' => $timestamp,
        ]);
        $this->assertDatabaseHas('awards', [
            'id' => $otherAwardId,
            'award_level' => 'other',
            'award_level_other' => 'ระดับสหวิทยาเขต',
        ]);
    }
}
