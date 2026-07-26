<?php

namespace Tests\Feature;

use App\Models\Personnel;
use App\Models\School;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AwardPersonnelSearchControllerTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->school = School::query()->default()->active()->firstOrFail();
    }

    public function test_guest_cannot_search_personnel(): void
    {
        $this->get(route('awards.personnel.search'))->assertRedirect(route('login'));
    }

    public function test_executive_can_search_personnel(): void
    {
        $user = User::factory()->create();
        $user->assignRole('executive');
        Personnel::factory()->create([
            'school_id' => $this->school->id,
            'first_name_th' => 'สมชาย',
            'status' => 'active',
        ]);

        $response = $this->actingAs($user)->get(route('awards.personnel.search', ['q' => 'สมชาย']));

        $response->assertOk();
        $response->assertJsonFragment(['first_name' => 'สมชาย']);
    }

    public function test_staff_can_search_personnel_by_staff_code(): void
    {
        $user = User::factory()->create();
        $user->assignRole('staff');
        $personnel = Personnel::factory()->create([
            'school_id' => $this->school->id,
            'status' => 'active',
        ]);

        $response = $this->actingAs($user)->get(route('awards.personnel.search', ['q' => $personnel->staff_code]));

        $response->assertOk();
        $response->assertJsonFragment(['staff_code' => $personnel->staff_code]);
    }

    public function test_search_excludes_inactive_and_other_school_personnel(): void
    {
        $user = User::factory()->create();
        $user->assignRole('staff');
        $otherSchool = School::factory()->create();

        Personnel::factory()->create([
            'school_id' => $this->school->id,
            'first_name_th' => 'ค้นหาเจอ',
            'status' => 'active',
        ]);
        Personnel::factory()->create([
            'school_id' => $this->school->id,
            'first_name_th' => 'ค้นหาไม่เจอคนปิด',
            'status' => 'inactive',
        ]);
        Personnel::factory()->create([
            'school_id' => $this->school->id,
            'first_name_th' => 'ค้นหาไม่เจอคนเกษียณ',
            'status' => 'active',
            'employment_status' => Personnel::EMPLOYMENT_STATUS_RETIRED,
        ]);
        Personnel::factory()->create([
            'school_id' => $otherSchool->id,
            'first_name_th' => 'ค้นหาไม่เจอโรงเรียนอื่น',
            'status' => 'active',
        ]);

        $response = $this->actingAs($user)->get(route('awards.personnel.search', ['q' => 'ค้นหา']));

        $response->assertOk()
            ->assertJsonFragment(['first_name' => 'ค้นหาเจอ'])
            ->assertJsonMissing(['first_name' => 'ค้นหาไม่เจอคนปิด'])
            ->assertJsonMissing(['first_name' => 'ค้นหาไม่เจอคนเกษียณ'])
            ->assertJsonMissing(['first_name' => 'ค้นหาไม่เจอโรงเรียนอื่น']);
    }
}
