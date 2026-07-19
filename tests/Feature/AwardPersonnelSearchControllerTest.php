<?php

namespace Tests\Feature;

use App\Models\Personnel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AwardPersonnelSearchControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
    }

    public function test_guest_cannot_search_personnel(): void
    {
        $this->get(route('awards.personnel.search'))->assertRedirect(route('login'));
    }

    public function test_executive_can_search_personnel(): void
    {
        $user = User::factory()->create();
        $user->assignRole('executive');
        Personnel::factory()->create(['first_name_th' => 'สมชาย', 'status' => 'active']);

        $response = $this->actingAs($user)->get(route('awards.personnel.search', ['q' => 'สมชาย']));

        $response->assertOk();
        $response->assertJsonFragment(['first_name' => 'สมชาย']);
    }

    public function test_staff_can_search_personnel_by_staff_code(): void
    {
        $user = User::factory()->create();
        $user->assignRole('staff');
        $personnel = Personnel::factory()->create(['status' => 'active']);

        $response = $this->actingAs($user)->get(route('awards.personnel.search', ['q' => $personnel->staff_code]));

        $response->assertOk();
        $response->assertJsonFragment(['staff_code' => $personnel->staff_code]);
    }
}
