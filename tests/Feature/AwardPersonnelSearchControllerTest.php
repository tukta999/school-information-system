<?php

namespace Tests\Feature;

use App\Models\OrganizationalUnit;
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

    public function test_staff_can_search_personnel_by_current_primary_organizational_unit(): void
    {
        $user = User::factory()->create();
        $user->assignRole('staff');
        $personnel = Personnel::factory()->create([
            'school_id' => $this->school->id,
            'first_name_th' => 'ครูคณิต',
            'status' => 'active',
        ]);
        $unit = OrganizationalUnit::factory()->create([
            'school_id' => $this->school->id,
            'unit_type' => OrganizationalUnit::TYPE_SUBJECT_GROUP,
            'name_th' => 'กลุ่มสาระการเรียนรู้คณิตศาสตร์',
        ]);
        $personnel->unitAssignments()->create([
            'organizational_unit_id' => $unit->id,
            'is_primary' => true,
            'start_date' => today()->subMonth(),
            'end_date' => null,
        ]);

        $this->actingAs($user)
            ->getJson(route('awards.personnel.search', ['q' => 'คณิตศาสตร์']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $personnel->id)
            ->assertJsonPath('data.0.organizational_unit_name', $unit->name_th);
    }

    public function test_unit_search_excludes_historical_non_primary_and_other_school_assignments(): void
    {
        $user = User::factory()->create();
        $user->assignRole('staff');
        $otherSchool = School::factory()->create();
        $unit = OrganizationalUnit::factory()->create([
            'school_id' => $this->school->id,
            'unit_type' => OrganizationalUnit::TYPE_WORK,
            'name_th' => 'งานค้นหาเฉพาะปัจจุบัน',
        ]);
        $otherSchoolUnit = OrganizationalUnit::factory()->create([
            'school_id' => $otherSchool->id,
            'unit_type' => OrganizationalUnit::TYPE_WORK,
            'name_th' => 'งานค้นหาเฉพาะปัจจุบัน',
        ]);

        $historical = Personnel::factory()->create(['school_id' => $this->school->id]);
        $historical->unitAssignments()->create([
            'organizational_unit_id' => $unit->id,
            'is_primary' => true,
            'start_date' => today()->subYear(),
            'end_date' => today()->subDay(),
        ]);
        $nonPrimary = Personnel::factory()->create(['school_id' => $this->school->id]);
        $nonPrimary->unitAssignments()->create([
            'organizational_unit_id' => $unit->id,
            'is_primary' => false,
            'start_date' => today()->subMonth(),
            'end_date' => null,
        ]);
        $otherSchoolPersonnel = Personnel::factory()->create(['school_id' => $otherSchool->id]);
        $otherSchoolPersonnel->unitAssignments()->create([
            'organizational_unit_id' => $otherSchoolUnit->id,
            'is_primary' => true,
            'start_date' => today()->subMonth(),
            'end_date' => null,
        ]);

        $this->actingAs($user)
            ->getJson(route('awards.personnel.search', ['q' => 'ค้นหาเฉพาะปัจจุบัน']))
            ->assertOk()
            ->assertJsonCount(0, 'data');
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
