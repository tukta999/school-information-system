<?php

namespace Tests\Feature;

use App\Models\Subject;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubjectTest extends TestCase
{
    use RefreshDatabase;

    public function test_subject_can_be_created(): void
    {
        $subject = Subject::create([
            'code' => 'MATH101',
            'name_th' => 'คณิตศาสตร์พื้นฐาน',
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('subjects', [
            'id' => $subject->id,
            'code' => 'MATH101',
            'name_th' => 'คณิตศาสตร์พื้นฐาน',
        ]);
    }

    public function test_subject_code_must_be_unique(): void
    {
        Subject::factory()->create(['code' => 'MATH101']);

        $this->expectException(QueryException::class);

        Subject::create([
            'code' => 'MATH101',
            'name_th' => 'คณิตศาสตร์เพิ่มเติม',
            'is_active' => true,
        ]);
    }

    public function test_scope_active_filters_inactive_subjects(): void
    {
        Subject::factory()->create(['is_active' => true]);
        Subject::factory()->inactive()->create();

        $this->assertEquals(1, Subject::active()->count());
    }
}
