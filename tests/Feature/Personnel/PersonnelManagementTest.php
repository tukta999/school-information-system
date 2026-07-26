<?php

namespace Tests\Feature\Personnel;

use App\Models\AcademicRank;
use App\Models\EmploymentType;
use App\Models\OrganizationalUnit;
use App\Models\Personnel;
use App\Models\Position;
use App\Models\School;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PersonnelManagementTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        \DB::table('schools')->delete();
        $this->school = School::factory()->default()->create();
    }

    public function test_only_personnel_manage_permission_grants_access(): void
    {
        $this->actingAs($this->userWithRole('staff'))
            ->get(route('settings.personnel.index'))
            ->assertForbidden();

        $this->actingAs($this->userWithRole('super_admin'))
            ->get(route('settings.personnel.index'))
            ->assertOk()
            ->assertSee('จัดการบุคลากร');
    }

    public function test_super_admin_can_create_personnel(): void
    {
        $type = EmploymentType::factory()->create(['is_active' => true]);

        $this->actingAs($this->userWithRole('super_admin'))
            ->post(route('settings.personnel.store'), [
                'employment_type_id' => $type->id,
                'staff_code' => 'T001',
                'prefix' => 'นาย',
                'first_name_th' => 'สมชาย',
                'last_name_th' => 'ใจดี',
                'gender' => 'male',
                'status' => 'active',
            ])
            ->assertRedirect(route('settings.personnel.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('personnel', [
            'staff_code' => 'T001',
            'first_name_th' => 'สมชาย',
            'school_id' => $this->school->id,
        ]);
    }

    public function test_employment_status_defaults_to_normal_and_can_be_updated(): void
    {
        $superAdmin = $this->userWithRole('super_admin');

        $this->actingAs($superAdmin)
            ->post(route('settings.personnel.store'), $this->validPayload())
            ->assertRedirect(route('settings.personnel.index'));

        $personnel = Personnel::where('staff_code', 'T900')->firstOrFail();

        $this->assertSame(Personnel::EMPLOYMENT_STATUS_NORMAL, $personnel->employment_status);
        $this->assertFalse($personnel->is_foreign_teacher);

        $this->actingAs($superAdmin)
            ->put(route('settings.personnel.update', $personnel), $this->validPayload([
                'employment_status' => Personnel::EMPLOYMENT_STATUS_RETIRED,
            ]))
            ->assertRedirect(route('settings.personnel.index'));

        $this->assertSame(Personnel::EMPLOYMENT_STATUS_RETIRED, $personnel->fresh()->employment_status);
        $this->assertSame('active', $personnel->fresh()->status);
    }

    public function test_invalid_employment_status_is_rejected(): void
    {
        $this->actingAs($this->userWithRole('super_admin'))
            ->post(route('settings.personnel.store'), $this->validPayload([
                'employment_status' => 'unknown-status',
            ]))
            ->assertSessionHasErrors('employment_status');

        $this->assertDatabaseCount('personnel', 0);
    }

    public function test_foreign_teacher_flag_is_validated_and_can_be_changed(): void
    {
        $superAdmin = $this->userWithRole('super_admin');

        $this->actingAs($superAdmin)
            ->post(route('settings.personnel.store'), $this->validPayload([
                'is_foreign_teacher' => 'foreign',
            ]))
            ->assertSessionHasErrors('is_foreign_teacher');

        $this->actingAs($superAdmin)
            ->post(route('settings.personnel.store'), $this->validPayload([
                'staff_code' => 'T901',
                'is_foreign_teacher' => '1',
            ]))
            ->assertRedirect(route('settings.personnel.index'));

        $personnel = Personnel::where('staff_code', 'T901')->firstOrFail();
        $this->assertTrue($personnel->is_foreign_teacher);

        $this->actingAs($superAdmin)
            ->put(route('settings.personnel.update', $personnel), $this->validPayload([
                'staff_code' => $personnel->staff_code,
                'is_foreign_teacher' => '0',
            ]))
            ->assertRedirect(route('settings.personnel.index'));

        $this->assertFalse($personnel->fresh()->is_foreign_teacher);
    }

    public function test_duplicate_staff_code_is_rejected(): void
    {
        Personnel::factory()->create(['staff_code' => 'T001', 'school_id' => $this->school->id]);

        $this->actingAs($this->userWithRole('super_admin'))
            ->post(route('settings.personnel.store'), [
                'staff_code' => 'T001',
                'prefix' => 'นาง',
                'first_name_th' => 'สมหมาย',
                'last_name_th' => 'ยิ้มแย้ม',
                'gender' => 'female',
                'status' => 'active',
            ])
            ->assertSessionHasErrors('staff_code');
    }

    public function test_citizen_id_uniqueness_enforced_via_hash(): void
    {
        Personnel::factory()->create([
            'school_id' => $this->school->id,
            'citizen_id' => '1000000000009',
        ]);

        $this->actingAs($this->userWithRole('super_admin'))
            ->post(route('settings.personnel.store'), [
                'staff_code' => 'T002',
                'prefix' => 'นาง',
                'first_name_th' => 'มาลี',
                'last_name_th' => 'สุขใจ',
                'citizen_id' => '1000000000009',
                'gender' => 'female',
                'status' => 'active',
            ])
            ->assertSessionHasErrors('citizen_id');

        $this->assertSame(1, Personnel::count());
    }

    public function test_citizen_id_can_be_updated_to_same_value(): void
    {
        $person = Personnel::factory()->create([
            'school_id' => $this->school->id,
            'citizen_id' => '1000000000009',
        ]);

        $this->actingAs($this->userWithRole('super_admin'))
            ->put(route('settings.personnel.update', $person), [
                'staff_code' => $person->staff_code,
                'prefix' => $person->prefix,
                'first_name_th' => $person->first_name_th,
                'last_name_th' => $person->last_name_th,
                'citizen_id' => '1000000000009',
                'gender' => $person->gender,
                'status' => 'active',
            ])
            ->assertRedirect(route('settings.personnel.index'));
    }

    public function test_edit_form_shows_current_assignments_and_rank_history_without_removed_dates(): void
    {
        $person = Personnel::factory()->create(['school_id' => $this->school->id]);
        $position = Position::factory()->create(['name_th' => 'ครูผู้สอน']);
        $unit = OrganizationalUnit::factory()->create([
            'school_id' => $this->school->id,
            'name_th' => 'กลุ่มสาระภาษาไทย',
        ]);
        $rank = AcademicRank::factory()->create(['name_th' => 'ชำนาญการ']);

        $person->positionHistories()->create([
            'position_id' => $position->id,
            'start_date' => today()->subYear(),
        ]);
        $person->unitAssignments()->create([
            'organizational_unit_id' => $unit->id,
            'is_primary' => true,
            'start_date' => today()->subYear(),
        ]);
        $person->rankHistories()->create([
            'academic_rank_id' => $rank->id,
            'effective_date' => today()->subYear(),
        ]);

        $this->actingAs($this->userWithRole('super_admin'))
            ->get(route('settings.personnel.edit', $person))
            ->assertOk()
            ->assertSee('แก้ไขข้อมูลบุคลากร')
            ->assertSeeInOrder([
                'ข้อมูลการจ้างงานและบัญชี',
                'ข้อมูลส่วนบุคคล',
                'ข้อมูลติดต่อและวันเริ่มงาน',
                'ตำแหน่ง กลุ่มสาระ/ฝ่าย/งาน และวิทยฐานะ',
            ])
            ->assertSee('personnel-form-section', false)
            ->assertSee('personnel-current-grid', false)
            ->assertSee('ตำแหน่ง')
            ->assertSee('กลุ่มสาระ/ฝ่าย/งาน')
            ->assertSee('วิทยฐานะปัจจุบัน')
            ->assertSee('ประวัติวิทยฐานะ')
            ->assertSee('ครูผู้สอน')
            ->assertSee('กลุ่มสาระภาษาไทย')
            ->assertSee('ชำนาญการ')
            ->assertDontSee('ตำแหน่งเริ่มต้น')
            ->assertDontSee('name="position_start_date"', false)
            ->assertDontSee('name="unit_start_date"', false);
    }

    public function test_can_update_personnel(): void
    {
        $person = Personnel::factory()->create(['school_id' => $this->school->id]);

        $this->actingAs($this->userWithRole('super_admin'))
            ->put(route('settings.personnel.update', $person), [
                'staff_code' => $person->staff_code,
                'prefix' => $person->prefix,
                'first_name_th' => 'ชื่อใหม่',
                'last_name_th' => $person->last_name_th,
                'gender' => $person->gender,
                'status' => 'active',
            ])
            ->assertRedirect(route('settings.personnel.index'))
            ->assertSessionHas('success');

        $this->assertSame('ชื่อใหม่', $person->fresh()->first_name_th);
    }

    public function test_toggle_active_flips_status(): void
    {
        $person = Personnel::factory()->create([
            'school_id' => $this->school->id,
            'status' => 'active',
        ]);

        $this->actingAs($this->userWithRole('super_admin'))
            ->patch(route('settings.personnel.toggle-active', $person))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('inactive', $person->fresh()->status);

        $this->actingAs($this->userWithRole('super_admin'))
            ->patch(route('settings.personnel.toggle-active', $person))
            ->assertSessionHas('success');

        $this->assertSame('active', $person->fresh()->status);
    }

    public function test_index_filters_by_search_and_status(): void
    {
        Personnel::factory()->create([
            'school_id' => $this->school->id,
            'first_name_th' => 'สมชาย',
            'status' => 'active',
        ]);
        Personnel::factory()->create([
            'school_id' => $this->school->id,
            'first_name_th' => 'มาลี',
            'status' => 'inactive',
        ]);

        $this->actingAs($this->userWithRole('super_admin'))
            ->get(route('settings.personnel.index', ['q' => 'สมชาย', 'status' => 'active']))
            ->assertOk()
            ->assertViewHas('personnel', fn ($p) => $p->total() === 1);
    }

    public function test_edit_returns_404_for_wrong_school(): void
    {
        $otherSchool = School::factory()->create();
        $person = Personnel::factory()->create(['school_id' => $otherSchool->id]);

        $this->actingAs($this->userWithRole('super_admin'))
            ->get(route('settings.personnel.edit', $person))
            ->assertNotFound();
    }

    public function test_default_employment_types_are_available(): void
    {
        $this->assertDatabaseCount('employment_types', 6);
        $this->assertDatabaseHas('employment_types', [
            'code' => 'CIVIL_SERVANT',
            'is_active' => true,
        ]);
    }

    public function test_create_links_user_and_creates_initial_histories(): void
    {
        $linkedUser = User::factory()->create();
        $employmentType = EmploymentType::where('code', 'CIVIL_SERVANT')->firstOrFail();
        $position = Position::factory()->create();
        $rank = AcademicRank::factory()->create();
        $unit = OrganizationalUnit::factory()->create([
            'school_id' => $this->school->id,
            'is_active' => true,
        ]);
        $effectiveDate = today()->subYear()->toDateString();

        $this->actingAs($this->userWithRole('super_admin'))
            ->post(route('settings.personnel.store'), $this->validPayload([
                'user_id' => $linkedUser->id,
                'employment_type_id' => $employmentType->id,
                'school_start_date' => $effectiveDate,
                'position_id' => $position->id,
                'position_number' => '1234',
                'organizational_unit_id' => $unit->id,
                'academic_rank_id' => $rank->id,
                'rank_effective_date' => $effectiveDate,
            ]))
            ->assertRedirect(route('settings.personnel.index'));

        $personnel = Personnel::where('staff_code', 'T900')->firstOrFail();

        $this->assertSame($linkedUser->id, $personnel->user_id);
        $this->assertDatabaseHas('personnel_position_histories', [
            'personnel_id' => $personnel->id,
            'position_id' => $position->id,
            'position_number' => '1234',
        ]);
        $this->assertDatabaseHas('personnel_unit_assignments', [
            'personnel_id' => $personnel->id,
            'organizational_unit_id' => $unit->id,
            'is_primary' => true,
        ]);
        $this->assertDatabaseHas('personnel_rank_histories', [
            'personnel_id' => $personnel->id,
            'academic_rank_id' => $rank->id,
        ]);
        $this->assertSame($effectiveDate, $personnel->positionHistories()->firstOrFail()->start_date->toDateString());
        $this->assertSame($effectiveDate, $personnel->unitAssignments()->firstOrFail()->start_date->toDateString());
        $this->assertSame($effectiveDate, $personnel->rankHistories()->firstOrFail()->effective_date->toDateString());
    }

    public function test_update_records_changes_without_overwriting_history(): void
    {
        $personnel = Personnel::factory()->create(['school_id' => $this->school->id]);
        $oldPosition = Position::factory()->create();
        $newPosition = Position::factory()->create();
        $oldRank = AcademicRank::factory()->create();
        $newRank = AcademicRank::factory()->create();
        $oldUnit = OrganizationalUnit::factory()->create(['school_id' => $this->school->id]);
        $newUnit = OrganizationalUnit::factory()->create(['school_id' => $this->school->id]);
        $oldDate = today()->subYear();
        $newDate = today();
        $expectedPreviousEndDate = today()->subDay()->toDateString();

        $oldPositionHistory = $personnel->positionHistories()->create([
            'position_id' => $oldPosition->id,
            'start_date' => $oldDate,
        ]);
        $oldUnitHistory = $personnel->unitAssignments()->create([
            'organizational_unit_id' => $oldUnit->id,
            'is_primary' => true,
            'start_date' => $oldDate,
        ]);
        $personnel->rankHistories()->create([
            'academic_rank_id' => $oldRank->id,
            'effective_date' => $oldDate,
        ]);

        $this->actingAs($this->userWithRole('super_admin'))
            ->put(route('settings.personnel.update', $personnel), $this->validPayload([
                'staff_code' => $personnel->staff_code,
                'prefix' => $personnel->prefix,
                'first_name_th' => $personnel->first_name_th,
                'last_name_th' => $personnel->last_name_th,
                'gender' => $personnel->gender,
                'position_id' => $newPosition->id,
                'organizational_unit_id' => $newUnit->id,
                'academic_rank_id' => $newRank->id,
                'rank_effective_date' => $newDate->toDateString(),
            ]))
            ->assertRedirect(route('settings.personnel.index'));

        $this->assertSame($expectedPreviousEndDate, $oldPositionHistory->fresh()->end_date->toDateString());
        $this->assertSame($expectedPreviousEndDate, $oldUnitHistory->fresh()->end_date->toDateString());
        $this->assertSame(2, $personnel->positionHistories()->count());
        $this->assertSame(2, $personnel->unitAssignments()->count());
        $this->assertSame(2, $personnel->rankHistories()->count());
        $this->assertSame($newPosition->id, $personnel->fresh()->currentPosition->position_id);
        $this->assertSame($newUnit->id, $personnel->fresh()->currentPrimaryUnitAssignment->organizational_unit_id);
        $this->assertSame($newRank->id, $personnel->fresh()->currentAcademicRank->academic_rank_id);
    }

    public function test_linked_user_cannot_be_assigned_to_second_personnel(): void
    {
        $linkedUser = User::factory()->create();
        Personnel::factory()->create([
            'school_id' => $this->school->id,
            'user_id' => $linkedUser->id,
        ]);

        $this->actingAs($this->userWithRole('super_admin'))
            ->post(route('settings.personnel.store'), $this->validPayload([
                'user_id' => $linkedUser->id,
            ]))
            ->assertSessionHasErrors('user_id');
    }

    public function test_inactive_current_employment_type_is_preserved_on_edit(): void
    {
        $employmentType = EmploymentType::factory()->inactive()->create();
        $personnel = Personnel::factory()->create([
            'school_id' => $this->school->id,
            'employment_type_id' => $employmentType->id,
        ]);

        $this->actingAs($this->userWithRole('super_admin'))
            ->get(route('settings.personnel.edit', $personnel))
            ->assertOk()
            ->assertSee($employmentType->name_th)
            ->assertSee('(ปิดใช้งาน)');

        $this->actingAs($this->userWithRole('super_admin'))
            ->put(route('settings.personnel.update', $personnel), $this->validPayload([
                'staff_code' => $personnel->staff_code,
                'prefix' => $personnel->prefix,
                'first_name_th' => $personnel->first_name_th,
                'last_name_th' => $personnel->last_name_th,
                'gender' => $personnel->gender,
                'employment_type_id' => $employmentType->id,
            ]))
            ->assertRedirect(route('settings.personnel.index'));

        $this->assertSame($employmentType->id, $personnel->fresh()->employment_type_id);
    }

    public function test_new_inactive_employment_type_is_rejected(): void
    {
        $employmentType = EmploymentType::factory()->inactive()->create();

        $this->actingAs($this->userWithRole('super_admin'))
            ->post(route('settings.personnel.store'), $this->validPayload([
                'employment_type_id' => $employmentType->id,
            ]))
            ->assertSessionHasErrors('employment_type_id');
    }

    public function test_invalid_citizen_id_checksum_is_rejected(): void
    {
        $this->actingAs($this->userWithRole('super_admin'))
            ->post(route('settings.personnel.store'), $this->validPayload([
                'citizen_id' => '1000000000000',
            ]))
            ->assertSessionHasErrors('citizen_id');
    }

    public function test_super_admin_can_view_and_update_citizen_id(): void
    {
        $personnel = Personnel::factory()->create([
            'school_id' => $this->school->id,
            'citizen_id' => '1000000000009',
        ]);
        $originalHash = $personnel->getAttributes()['citizen_id_hash'];

        $this->actingAs($this->userWithRole('super_admin'))
            ->get(route('settings.personnel.edit', $personnel))
            ->assertOk()
            ->assertSee('value="1000000000009"', false)
            ->assertSee('type="password"', false)
            ->assertSee('data-toggle-password="personnel-citizen-id"', false);

        $this->actingAs($this->userWithRole('super_admin'))
            ->put(route('settings.personnel.update', $personnel), $this->validPayload([
                'staff_code' => $personnel->staff_code,
                'prefix' => $personnel->prefix,
                'first_name_th' => $personnel->first_name_th,
                'last_name_th' => $personnel->last_name_th,
                'gender' => $personnel->gender,
                'citizen_id' => '1000000000017',
            ]))
            ->assertRedirect(route('settings.personnel.index'));

        $updatedPersonnel = $personnel->fresh();

        $this->assertSame('1000000000017', $updatedPersonnel->citizen_id);
        $this->assertNotSame($originalHash, $updatedPersonnel->getAttributes()['citizen_id_hash']);
    }

    public function test_blank_citizen_id_keeps_existing_id(): void
    {
        $personnel = Personnel::factory()->create([
            'school_id' => $this->school->id,
            'citizen_id' => '1000000000009',
        ]);
        $originalHash = $personnel->getAttributes()['citizen_id_hash'];

        $this->actingAs($this->userWithRole('super_admin'))
            ->put(route('settings.personnel.update', $personnel), $this->validPayload([
                'staff_code' => $personnel->staff_code,
                'prefix' => $personnel->prefix,
                'first_name_th' => $personnel->first_name_th,
                'last_name_th' => $personnel->last_name_th,
                'gender' => $personnel->gender,
                'citizen_id' => '',
            ]))
            ->assertRedirect(route('settings.personnel.index'));

        $this->assertSame($originalHash, $personnel->fresh()->getAttributes()['citizen_id_hash']);
    }

    public function test_non_super_admin_cannot_view_or_change_citizen_id(): void
    {
        $personnel = Personnel::factory()->create([
            'school_id' => $this->school->id,
            'citizen_id' => '1000000000009',
        ]);
        $delegatedUser = User::factory()->create();
        $delegatedUser->givePermissionTo('personnel.manage');

        $this->actingAs($delegatedUser)
            ->get(route('settings.personnel.edit', $personnel))
            ->assertOk()
            ->assertDontSee('1000000000009')
            ->assertDontSee('name="citizen_id"', false);

        $this->actingAs($delegatedUser)
            ->put(route('settings.personnel.update', $personnel), $this->validPayload([
                'staff_code' => $personnel->staff_code,
                'prefix' => $personnel->prefix,
                'first_name_th' => $personnel->first_name_th,
                'last_name_th' => $personnel->last_name_th,
                'gender' => $personnel->gender,
                'citizen_id' => '1000000000017',
            ]))
            ->assertSessionHasErrors('citizen_id');

        $this->assertSame('1000000000009', $personnel->fresh()->citizen_id);
    }

    public function test_future_birth_date_and_start_date_before_birth_are_rejected(): void
    {
        $this->actingAs($this->userWithRole('super_admin'))
            ->post(route('settings.personnel.store'), $this->validPayload([
                'birth_date' => today()->addDay()->toDateString(),
            ]))
            ->assertSessionHasErrors('birth_date');

        $this->actingAs($this->userWithRole('super_admin'))
            ->post(route('settings.personnel.store'), $this->validPayload([
                'staff_code' => 'T901',
                'birth_date' => '2000-01-01',
                'school_start_date' => '1999-01-01',
            ]))
            ->assertSessionHasErrors('school_start_date');
    }

    public function test_custom_prefix_can_be_retained(): void
    {
        $personnel = Personnel::factory()->create([
            'school_id' => $this->school->id,
            'prefix' => 'ผศ.ดร.',
        ]);

        $this->actingAs($this->userWithRole('super_admin'))
            ->get(route('settings.personnel.edit', $personnel))
            ->assertOk()
            ->assertSee('value="ผศ.ดร."', false);

        $this->actingAs($this->userWithRole('super_admin'))
            ->put(route('settings.personnel.update', $personnel), $this->validPayload([
                'staff_code' => $personnel->staff_code,
                'prefix' => 'ผศ.ดร.',
                'first_name_th' => $personnel->first_name_th,
                'last_name_th' => $personnel->last_name_th,
                'gender' => $personnel->gender,
            ]))
            ->assertRedirect(route('settings.personnel.index'));

        $this->assertSame('ผศ.ดร.', $personnel->fresh()->prefix);
    }

    public function test_update_and_toggle_return_404_for_wrong_school(): void
    {
        $otherSchool = School::factory()->create();
        $personnel = Personnel::factory()->create(['school_id' => $otherSchool->id]);
        $superAdmin = $this->userWithRole('super_admin');

        $this->actingAs($superAdmin)
            ->put(route('settings.personnel.update', $personnel), $this->validPayload([
                'staff_code' => $personnel->staff_code,
                'prefix' => $personnel->prefix,
                'first_name_th' => $personnel->first_name_th,
                'last_name_th' => $personnel->last_name_th,
                'gender' => $personnel->gender,
            ]))
            ->assertNotFound();

        $this->actingAs($superAdmin)
            ->patch(route('settings.personnel.toggle-active', $personnel))
            ->assertNotFound();
    }

    public function test_mutating_routes_require_personnel_manage_permission(): void
    {
        $personnel = Personnel::factory()->create(['school_id' => $this->school->id]);
        $staff = $this->userWithRole('staff');

        $this->actingAs($staff)
            ->post(route('settings.personnel.store'), $this->validPayload())
            ->assertForbidden();

        $this->actingAs($staff)
            ->put(route('settings.personnel.update', $personnel), $this->validPayload([
                'staff_code' => $personnel->staff_code,
            ]))
            ->assertForbidden();

        $this->actingAs($staff)
            ->patch(route('settings.personnel.toggle-active', $personnel))
            ->assertForbidden();
    }

    public function test_unit_from_another_school_is_rejected(): void
    {
        $otherSchool = School::factory()->create();
        $otherUnit = OrganizationalUnit::factory()->create([
            'school_id' => $otherSchool->id,
            'is_active' => true,
        ]);

        $this->actingAs($this->userWithRole('super_admin'))
            ->post(route('settings.personnel.store'), $this->validPayload([
                'organizational_unit_id' => $otherUnit->id,
            ]))
            ->assertSessionHasErrors('organizational_unit_id');
    }

    public function test_same_day_position_and_unit_changes_are_treated_as_corrections(): void
    {
        $personnel = Personnel::factory()->create(['school_id' => $this->school->id]);
        $oldPosition = Position::factory()->create();
        $newPosition = Position::factory()->create();
        $oldUnit = OrganizationalUnit::factory()->create(['school_id' => $this->school->id]);
        $newUnit = OrganizationalUnit::factory()->create(['school_id' => $this->school->id]);

        $personnel->positionHistories()->create([
            'position_id' => $oldPosition->id,
            'start_date' => today(),
        ]);
        $personnel->unitAssignments()->create([
            'organizational_unit_id' => $oldUnit->id,
            'is_primary' => true,
            'start_date' => today(),
        ]);

        $this->actingAs($this->userWithRole('super_admin'))
            ->put(route('settings.personnel.update', $personnel), $this->validPayload([
                'staff_code' => $personnel->staff_code,
                'prefix' => $personnel->prefix,
                'first_name_th' => $personnel->first_name_th,
                'last_name_th' => $personnel->last_name_th,
                'gender' => $personnel->gender,
                'position_id' => $newPosition->id,
                'organizational_unit_id' => $newUnit->id,
            ]))
            ->assertRedirect(route('settings.personnel.index'));

        $this->assertSame(1, $personnel->positionHistories()->count());
        $this->assertSame(1, $personnel->unitAssignments()->count());
        $this->assertSame($newPosition->id, $personnel->positionHistories()->firstOrFail()->position_id);
        $this->assertSame($newUnit->id, $personnel->unitAssignments()->firstOrFail()->organizational_unit_id);
        $this->assertNull($personnel->positionHistories()->firstOrFail()->end_date);
        $this->assertNull($personnel->unitAssignments()->firstOrFail()->end_date);
    }

    public function test_rank_change_requires_promotion_date_and_preserves_history(): void
    {
        $personnel = Personnel::factory()->create(['school_id' => $this->school->id]);
        $currentRank = AcademicRank::factory()->create();
        $promotedRank = AcademicRank::factory()->create();

        $personnel->rankHistories()->create([
            'academic_rank_id' => $currentRank->id,
            'effective_date' => today()->subYear(),
        ]);

        $this->actingAs($this->userWithRole('super_admin'))
            ->put(route('settings.personnel.update', $personnel), $this->validPayload([
                'staff_code' => $personnel->staff_code,
                'prefix' => $personnel->prefix,
                'first_name_th' => $personnel->first_name_th,
                'last_name_th' => $personnel->last_name_th,
                'gender' => $personnel->gender,
                'academic_rank_id' => $currentRank->id,
            ]))
            ->assertRedirect(route('settings.personnel.index'));

        $this->assertSame(1, $personnel->rankHistories()->count());

        $this->actingAs($this->userWithRole('super_admin'))
            ->put(route('settings.personnel.update', $personnel), $this->validPayload([
                'staff_code' => $personnel->staff_code,
                'prefix' => $personnel->prefix,
                'first_name_th' => $personnel->first_name_th,
                'last_name_th' => $personnel->last_name_th,
                'gender' => $personnel->gender,
                'academic_rank_id' => $promotedRank->id,
            ]))
            ->assertSessionHasErrors('rank_effective_date');

        $this->actingAs($this->userWithRole('super_admin'))
            ->put(route('settings.personnel.update', $personnel), $this->validPayload([
                'staff_code' => $personnel->staff_code,
                'prefix' => $personnel->prefix,
                'first_name_th' => $personnel->first_name_th,
                'last_name_th' => $personnel->last_name_th,
                'gender' => $personnel->gender,
                'academic_rank_id' => $promotedRank->id,
                'rank_effective_date' => today()->toDateString(),
            ]))
            ->assertRedirect(route('settings.personnel.index'));

        $this->assertSame(2, $personnel->rankHistories()->count());
        $this->assertSame($promotedRank->id, $personnel->fresh()->currentAcademicRank->academic_rank_id);
    }

    public function test_index_shows_current_assignments_and_linked_account(): void
    {
        $linkedUser = User::factory()->create(['email' => 'linked-personnel@example.com']);
        $personnel = Personnel::factory()->create([
            'school_id' => $this->school->id,
            'user_id' => $linkedUser->id,
        ]);
        $position = Position::factory()->create(['name_th' => 'ครูผู้สอน']);
        $rank = AcademicRank::factory()->create(['name_th' => 'ชำนาญการ']);
        $unit = OrganizationalUnit::factory()->create([
            'school_id' => $this->school->id,
            'name_th' => 'กลุ่มสาระวิทยาศาสตร์',
        ]);

        $personnel->positionHistories()->create([
            'position_id' => $position->id,
            'start_date' => today()->subYear(),
        ]);
        $personnel->rankHistories()->create([
            'academic_rank_id' => $rank->id,
            'effective_date' => today()->subYear(),
        ]);
        $personnel->unitAssignments()->create([
            'organizational_unit_id' => $unit->id,
            'is_primary' => true,
            'start_date' => today()->subYear(),
        ]);

        $this->actingAs($this->userWithRole('super_admin'))
            ->get(route('settings.personnel.index'))
            ->assertOk()
            ->assertSee('ครูผู้สอน')
            ->assertSee('ชำนาญการ')
            ->assertSee('กลุ่มสาระวิทยาศาสตร์')
            ->assertSee('กลุ่มสาระ/ฝ่าย/งาน')
            ->assertSee('linked-personnel@example.com');
    }

    private function validPayload(array $overrides = []): array
    {
        return array_replace([
            'staff_code' => 'T900',
            'prefix' => 'นาย',
            'first_name_th' => 'ทดสอบ',
            'last_name_th' => 'ระบบ',
            'gender' => 'male',
            'status' => 'active',
        ], $overrides);
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }
}
