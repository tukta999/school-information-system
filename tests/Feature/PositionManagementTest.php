<?php

namespace Tests\Feature;

use App\Models\PersonnelPositionHistory;
use App\Models\Position;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PositionManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_only_super_admin_can_access_position_management(): void
    {
        $this->actingAs($this->userWithRole('admin'))
            ->get(route('settings.positions.index'))
            ->assertForbidden();

        $this->actingAs($this->userWithRole('super_admin'))
            ->get(route('settings.positions.index'))
            ->assertOk()
            ->assertSee('ข้อมูลตำแหน่ง');
    }

    public function test_super_admin_can_create_a_position(): void
    {
        $this->actingAs($this->userWithRole('super_admin'))
            ->post(route('settings.positions.store'), [
                'code' => ' tch-01 ',
                'name_th' => ' ครู ',
                'position_type' => Position::TYPE_TEACHER,
                'is_management' => 0,
                'sort_order' => 10,
                'is_active' => 1,
            ])
            ->assertRedirect(route('settings.positions.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('positions', [
            'code' => 'TCH-01',
            'name_th' => 'ครู',
            'position_type' => Position::TYPE_TEACHER,
            'is_management' => false,
            'sort_order' => 10,
            'is_active' => true,
        ]);
    }

    public function test_create_and_referenced_edit_forms_render(): void
    {
        $superAdmin = $this->userWithRole('super_admin');

        $this->actingAs($superAdmin)
            ->get(route('settings.positions.create'))
            ->assertOk()
            ->assertSee('เพิ่มตำแหน่ง')
            ->assertSee('กลุ่มตำแหน่ง');

        $position = Position::factory()->create();
        PersonnelPositionHistory::factory()->create(['position_id' => $position->id]);

        $this->actingAs($superAdmin)
            ->get(route('settings.positions.edit', $position))
            ->assertOk()
            ->assertSee('แก้ไขตำแหน่ง')
            ->assertSee('มีข้อมูลอ้างอิงแล้ว');
    }

    public function test_invalid_type_and_duplicate_code_are_rejected(): void
    {
        Position::factory()->create(['code' => 'TCH-01']);
        $superAdmin = $this->userWithRole('super_admin');

        $this->actingAs($superAdmin)
            ->post(route('settings.positions.store'), [
                'code' => 'tch-01',
                'name_th' => 'ครูอีกรายการ',
                'position_type' => 'contract',
                'is_management' => 0,
                'sort_order' => 0,
                'is_active' => 1,
            ])
            ->assertSessionHasErrors(['code', 'position_type']);

        $this->assertSame(1, Position::count());
    }

    public function test_referenced_position_locks_identity_fields_but_allows_other_edits(): void
    {
        $position = Position::factory()->create([
            'code' => 'TCH-01',
            'name_th' => 'ครู',
            'position_type' => Position::TYPE_TEACHER,
            'is_management' => false,
            'is_active' => true,
        ]);
        PersonnelPositionHistory::factory()->create(['position_id' => $position->id]);
        $superAdmin = $this->userWithRole('super_admin');

        $this->actingAs($superAdmin)
            ->from(route('settings.positions.edit', $position))
            ->put(route('settings.positions.update', $position), [
                'code' => 'ADM-01',
                'name_th' => 'ครู',
                'position_type' => Position::TYPE_ADMINISTRATOR,
                'is_management' => 1,
                'sort_order' => 1,
                'is_active' => 1,
            ])
            ->assertRedirect(route('settings.positions.edit', $position))
            ->assertSessionHasErrors(['code', 'position_type', 'is_management']);

        $this->actingAs($superAdmin)
            ->put(route('settings.positions.update', $position), [
                'code' => 'TCH-01',
                'name_th' => 'ครูผู้สอน',
                'position_type' => Position::TYPE_TEACHER,
                'is_management' => 0,
                'sort_order' => 25,
                'is_active' => 0,
            ])
            ->assertRedirect(route('settings.positions.index'));

        $position->refresh();
        $this->assertSame('ครูผู้สอน', $position->name_th);
        $this->assertSame(25, $position->sort_order);
        $this->assertFalse($position->is_active);
    }

    public function test_index_filters_positions_counts_references_and_toggles_status(): void
    {
        $position = Position::factory()->create([
            'code' => 'TCH-01',
            'name_th' => 'ครู',
            'position_type' => Position::TYPE_TEACHER,
            'is_active' => true,
        ]);
        Position::factory()->create([
            'code' => 'OFF-01',
            'name_th' => 'เจ้าหน้าที่',
            'position_type' => Position::TYPE_SUPPORT_STAFF,
            'is_active' => false,
        ]);
        PersonnelPositionHistory::factory()->create(['position_id' => $position->id]);
        $superAdmin = $this->userWithRole('super_admin');

        $this->actingAs($superAdmin)
            ->get(route('settings.positions.index', [
                'q' => 'ครู',
                'type' => Position::TYPE_TEACHER,
                'status' => 'active',
            ]))
            ->assertOk()
            ->assertViewHas('positions', function ($positions) use ($position) {
                $listedPosition = $positions->firstWhere('id', $position->id);

                return $positions->total() === 1
                    && $listedPosition
                    && $listedPosition->reference_count === 1;
            });

        $this->actingAs($superAdmin)
            ->patch(route('settings.positions.toggle-active', $position))
            ->assertSessionHas('success');

        $this->assertFalse($position->fresh()->is_active);
    }

    public function test_database_prevents_deleting_a_referenced_position(): void
    {
        $position = Position::factory()->create();
        $history = PersonnelPositionHistory::factory()->create(['position_id' => $position->id]);

        try {
            $position->delete();
            $this->fail('A referenced position must not be deletable.');
        } catch (QueryException) {
            // The foreign key must preserve both the position and its history.
        }

        $this->assertDatabaseHas('positions', ['id' => $position->id]);
        $this->assertDatabaseHas('personnel_position_histories', ['id' => $history->id]);
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }
}
