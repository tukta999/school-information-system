<?php

namespace Tests\Feature;

use App\Models\AcademicRank;
use App\Models\PersonnelRankHistory;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AcademicRankManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_only_super_admin_can_access_academic_rank_management(): void
    {
        $this->actingAs($this->userWithRole('admin'))
            ->get(route('settings.academic-ranks.index'))
            ->assertForbidden();

        $this->actingAs($this->userWithRole('super_admin'))
            ->get(route('settings.academic-ranks.index'))
            ->assertOk()
            ->assertSee('วิทยฐานะข้าราชการ');
    }

    public function test_super_admin_can_create_an_academic_rank(): void
    {
        $this->actingAs($this->userWithRole('super_admin'))
            ->post(route('settings.academic-ranks.store'), [
                'code' => ' sr-prof ',
                'name_th' => ' ชำนาญการพิเศษ ',
                'rank_order' => 20,
                'is_active' => 1,
            ])
            ->assertRedirect(route('settings.academic-ranks.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('academic_ranks', [
            'code' => 'SR-PROF',
            'name_th' => 'ชำนาญการพิเศษ',
            'rank_order' => 20,
            'is_active' => true,
        ]);
    }

    public function test_create_and_referenced_edit_forms_render(): void
    {
        $superAdmin = $this->userWithRole('super_admin');

        $this->actingAs($superAdmin)
            ->get(route('settings.academic-ranks.create'))
            ->assertOk()
            ->assertSee('เพิ่มวิทยฐานะ')
            ->assertSee('ลำดับระดับ');

        $academicRank = AcademicRank::factory()->create();
        PersonnelRankHistory::factory()->create(['academic_rank_id' => $academicRank->id]);

        $this->actingAs($superAdmin)
            ->get(route('settings.academic-ranks.edit', $academicRank))
            ->assertOk()
            ->assertSee('แก้ไขวิทยฐานะ')
            ->assertSee('มีข้อมูลอ้างอิงแล้ว');
    }

    public function test_duplicate_code_is_rejected(): void
    {
        AcademicRank::factory()->create(['code' => 'PROF-01']);

        $this->actingAs($this->userWithRole('super_admin'))
            ->post(route('settings.academic-ranks.store'), [
                'code' => 'prof-01',
                'name_th' => 'เชี่ยวชาญ',
                'rank_order' => 30,
                'is_active' => 1,
            ])
            ->assertSessionHasErrors('code');

        $this->assertSame(1, AcademicRank::count());
    }

    public function test_referenced_academic_rank_locks_code_but_allows_other_edits(): void
    {
        $academicRank = AcademicRank::factory()->create([
            'code' => 'PROF-01',
            'name_th' => 'ชำนาญการ',
            'rank_order' => 10,
            'is_active' => true,
        ]);
        PersonnelRankHistory::factory()->create(['academic_rank_id' => $academicRank->id]);
        $superAdmin = $this->userWithRole('super_admin');

        $this->actingAs($superAdmin)
            ->from(route('settings.academic-ranks.edit', $academicRank))
            ->put(route('settings.academic-ranks.update', $academicRank), [
                'code' => 'PROF-02',
                'name_th' => 'ชำนาญการ',
                'rank_order' => 10,
                'is_active' => 1,
            ])
            ->assertRedirect(route('settings.academic-ranks.edit', $academicRank))
            ->assertSessionHasErrors('code');

        $this->actingAs($superAdmin)
            ->put(route('settings.academic-ranks.update', $academicRank), [
                'code' => 'PROF-01',
                'name_th' => 'ครูชำนาญการ',
                'rank_order' => 15,
                'is_active' => 0,
            ])
            ->assertRedirect(route('settings.academic-ranks.index'));

        $academicRank->refresh();
        $this->assertSame('ครูชำนาญการ', $academicRank->name_th);
        $this->assertSame(15, $academicRank->rank_order);
        $this->assertFalse($academicRank->is_active);
    }

    public function test_index_filters_counts_references_and_toggles_status(): void
    {
        $academicRank = AcademicRank::factory()->create([
            'code' => 'PROF-01',
            'name_th' => 'ชำนาญการ',
            'rank_order' => 10,
            'is_active' => true,
        ]);
        AcademicRank::factory()->create([
            'code' => 'EXPERT-01',
            'name_th' => 'เชี่ยวชาญ',
            'rank_order' => 30,
            'is_active' => false,
        ]);
        PersonnelRankHistory::factory()->create(['academic_rank_id' => $academicRank->id]);
        $superAdmin = $this->userWithRole('super_admin');

        $this->actingAs($superAdmin)
            ->get(route('settings.academic-ranks.index', [
                'q' => 'ชำนาญ',
                'status' => 'active',
            ]))
            ->assertOk()
            ->assertViewHas('academicRanks', function ($academicRanks) use ($academicRank) {
                $listedRank = $academicRanks->firstWhere('id', $academicRank->id);

                return $academicRanks->total() === 1
                    && $listedRank
                    && $listedRank->reference_count === 1;
            });

        $this->actingAs($superAdmin)
            ->patch(route('settings.academic-ranks.toggle-active', $academicRank))
            ->assertSessionHas('success');

        $this->assertFalse($academicRank->fresh()->is_active);
    }

    public function test_database_prevents_deleting_a_referenced_academic_rank(): void
    {
        $academicRank = AcademicRank::factory()->create();
        $history = PersonnelRankHistory::factory()->create(['academic_rank_id' => $academicRank->id]);

        try {
            $academicRank->delete();
            $this->fail('A referenced academic rank must not be deletable.');
        } catch (QueryException) {
            // The foreign key must preserve both the rank and its history.
        }

        $this->assertDatabaseHas('academic_ranks', ['id' => $academicRank->id]);
        $this->assertDatabaseHas('personnel_rank_histories', ['id' => $history->id]);
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }
}
