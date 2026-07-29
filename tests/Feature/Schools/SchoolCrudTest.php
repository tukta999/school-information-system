<?php

namespace Tests\Feature\Schools;

use App\Models\AcademicYear;
use App\Models\OrganizationalUnit;
use App\Models\School;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use App\Services\SchoolContextService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SchoolCrudTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $executive;
    protected User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');

        $this->executive = User::factory()->create();
        $this->executive->assignRole('executive');

        $this->staff = User::factory()->create();
        $this->staff->assignRole('staff');
    }

    // ─── Index ─────────────────────────────────────────────────────────────

    public function test_admin_can_view_schools_index(): void
    {
        School::factory()->count(3)->create();

        $this->actingAs($this->admin)
            ->get(route('settings.schools.index'))
            ->assertOk()
            ->assertViewIs('settings.schools.index');
    }

    public function test_executive_cannot_view_schools_index(): void
    {
        $this->actingAs($this->executive)
            ->get(route('settings.schools.index'))
            ->assertForbidden();
    }

    public function test_staff_cannot_view_schools_index(): void
    {
        $this->actingAs($this->staff)
            ->get(route('settings.schools.index'))
            ->assertForbidden();
    }

    public function test_guest_is_redirected_from_schools_index(): void
    {
        $this->get(route('settings.schools.index'))
            ->assertRedirect(route('login'));
    }

    // ─── Create / Store ────────────────────────────────────────────────────

    public function test_admin_can_create_school(): void
    {
        $this->actingAs($this->admin)
            ->get(route('settings.schools.create'))
            ->assertOk();
    }

    public function test_admin_can_store_school(): void
    {
        $data = [
            'name_th'   => 'โรงเรียนทดสอบ',
            'name_en'   => 'Test School',
            'is_active' => '1',
            'is_default'=> '0',
        ];

        $response = $this->actingAs($this->admin)
            ->post(route('settings.schools.store'), $data);

        $response->assertRedirect();
        $this->assertDatabaseHas('schools', ['name_th' => 'โรงเรียนทดสอบ']);
    }

    public function test_store_validates_required_name_th(): void
    {
        $this->actingAs($this->admin)
            ->post(route('settings.schools.store'), ['is_active' => '1', 'is_default' => '0'])
            ->assertSessionHasErrors('name_th');
    }

    public function test_store_validates_unique_school_code(): void
    {
        School::factory()->create(['school_code' => 'CODE001']);

        $this->actingAs($this->admin)
            ->post(route('settings.schools.store'), [
                'school_code' => 'CODE001',
                'name_th'     => 'โรงเรียนใหม่',
                'is_active'   => '1',
                'is_default'  => '0',
            ])
            ->assertSessionHasErrors('school_code');
    }

    // ─── Show ──────────────────────────────────────────────────────────────

    public function test_admin_can_view_school_detail(): void
    {
        $school = School::factory()->create();

        $this->actingAs($this->admin)
            ->get(route('settings.schools.show', $school))
            ->assertOk()
            ->assertViewIs('settings.schools.show')
            ->assertSee($school->name_th);
    }

    public function test_school_logo_is_publicly_available_for_the_public_dashboard(): void
    {
        Storage::fake('local');
        $path = 'schools/logos/public-school-logo.png';
        Storage::disk('local')->put($path, 'public-logo-content');
        $school = School::factory()->create(['logo_path' => $path]);

        $response = $this->get(route('settings.schools.logo', $school));

        $response->assertOk();
        $this->assertSame('public-logo-content', $response->streamedContent());
    }

    // ─── Edit / Update ─────────────────────────────────────────────────────

    public function test_admin_can_edit_school(): void
    {
        $school = School::factory()->create();

        $this->actingAs($this->admin)
            ->get(route('settings.schools.edit', $school))
            ->assertOk();
    }

    public function test_admin_can_update_school(): void
    {
        $school = School::factory()->create(['name_th' => 'ชื่อเดิม']);

        $this->actingAs($this->admin)
            ->put(route('settings.schools.update', $school), [
                'name_th'   => 'ชื่อใหม่',
                'is_active' => '1',
                'is_default'=> '0',
            ])
            ->assertRedirect(route('settings.schools.show', $school));

        $this->assertDatabaseHas('schools', ['id' => $school->id, 'name_th' => 'ชื่อใหม่']);
    }

    // ─── Destroy ───────────────────────────────────────────────────────────

    public function test_admin_can_delete_non_default_school_with_no_relations(): void
    {
        $school = School::factory()->create(['is_default' => false]);

        $this->actingAs($this->admin)
            ->delete(route('settings.schools.destroy', $school))
            ->assertRedirect(route('settings.schools.index'));

        $this->assertSoftDeleted('schools', ['id' => $school->id]);
    }

    public function test_cannot_delete_default_school(): void
    {
        $school = School::factory()->default()->create();

        $this->actingAs($this->admin)
            ->delete(route('settings.schools.destroy', $school))
            ->assertRedirect();

        $this->assertDatabaseHas('schools', ['id' => $school->id, 'deleted_at' => null]);
    }

    // ─── Set Default ───────────────────────────────────────────────────────

    public function test_set_default_changes_default_school(): void
    {
        $old = School::factory()->default()->create();
        $new = School::factory()->create(['is_default' => false]);

        $this->actingAs($this->admin)
            ->post(route('settings.schools.set-default', $new));

        $this->assertTrue($new->fresh()->is_default);
        $this->assertFalse($old->fresh()->is_default);
    }

    public function test_only_one_default_school_at_a_time(): void
    {
        School::factory()->count(3)->create(['is_default' => false]);
        $target = School::factory()->create(['is_default' => false]);

        $this->actingAs($this->admin)
            ->post(route('settings.schools.set-default', $target));

        $this->assertEquals(1, School::where('is_default', true)->count());
    }

    // ─── Toggle Active ─────────────────────────────────────────────────────

    public function test_admin_can_toggle_school_active(): void
    {
        $school = School::factory()->create(['is_active' => true, 'is_default' => false]);

        $this->actingAs($this->admin)
            ->patch(route('settings.schools.toggle-active', $school));

        $this->assertFalse($school->fresh()->is_active);
    }

    public function test_cannot_deactivate_only_default_school(): void
    {
        School::query()->forceDelete(); // ล้าง migration school ออกก่อน
        $school = School::factory()->default()->create(['is_active' => true]);

        $this->actingAs($this->admin)
            ->patch(route('settings.schools.toggle-active', $school));

        $this->assertTrue($school->fresh()->is_active);
    }

    // ─── Logo Upload ───────────────────────────────────────────────────────

    public function test_admin_can_upload_logo(): void
    {
        Storage::fake('local');

        $school = School::factory()->create(['logo_path' => null]);

        $file = UploadedFile::fake()->image('logo.png', 200, 200);

        $this->actingAs($this->admin)
            ->put(route('settings.schools.update', $school), [
                'name_th'   => $school->name_th,
                'is_active' => '1',
                'is_default'=> '0',
                'logo'      => $file,
            ])
            ->assertRedirect();

        $this->assertNotNull($school->fresh()->logo_path);
        Storage::disk('local')->assertExists($school->fresh()->logo_path);
    }

    public function test_store_rejects_logo_wrong_type(): void
    {
        Storage::fake('local');

        $this->actingAs($this->admin)
            ->post(route('settings.schools.store'), [
                'name_th'    => 'โรงเรียนทดสอบ',
                'is_active'  => '1',
                'is_default' => '0',
                'logo'       => UploadedFile::fake()->create('logo.svg', 10, 'image/svg+xml'),
            ])
            ->assertSessionHasErrors('logo');
    }

    public function test_store_rejects_logo_exceeding_size(): void
    {
        Storage::fake('local');

        $this->actingAs($this->admin)
            ->post(route('settings.schools.store'), [
                'name_th'    => 'โรงเรียนทดสอบ',
                'is_active'  => '1',
                'is_default' => '0',
                'logo'       => UploadedFile::fake()->image('logo.png')->size(10241),
            ])
            ->assertSessionHasErrors('logo');
    }

    // ─── SchoolContextService ──────────────────────────────────────────────

    public function test_school_context_service_falls_back_when_no_default_school(): void
    {
        School::query()->forceDelete(); // ล้าง migration school ออกก่อนทดสอบ fallback
        $service = app(SchoolContextService::class);

        $this->assertNull($service->getDefaultSchool());

        $name = $service->getDefaultSchoolName();
        $this->assertNotEmpty($name);
        $this->assertIsString($name);
    }

    public function test_admin_can_delete_logo(): void
    {
        Storage::fake('local');

        Storage::disk('local')->put('schools/logos/logo.png', 'fake');
        $school = School::factory()->create(['logo_path' => 'schools/logos/logo.png']);

        $this->actingAs($this->admin)
            ->delete(route('settings.schools.logo.delete', $school))
            ->assertRedirect();

        $this->assertNull($school->fresh()->logo_path);
    }

    // ─── Phase 2: Relations & Deletion Protection ──────────────────────────

    public function test_academic_year_belongs_to_school(): void
    {
        $school = School::factory()->create();
        $year = AcademicYear::create([
            'year_be'   => 2567,
            'status'    => 'open',
            'school_id' => $school->id,
        ]);

        $this->assertTrue($school->academicYears()->where('id', $year->id)->exists());
        $this->assertEquals($school->id, $year->fresh()->school_id);
    }

    public function test_organizational_unit_belongs_to_school(): void
    {
        $school = School::factory()->create();
        $unit = OrganizationalUnit::create([
            'name_th'   => 'กลุ่มบริหาร',
            'code'      => 'ADMIN01',
            'unit_type' => 'department',
            'school_id' => $school->id,
        ]);

        $this->assertTrue($school->organizationalUnits()->where('id', $unit->id)->exists());
        $this->assertEquals($school->id, $unit->fresh()->school_id);
    }

    public function test_personnel_belongs_to_school(): void
    {
        $school = School::factory()->create();
        DB::table('personnel')->insert([
            'first_name_th' => 'สมชาย',
            'last_name_th'  => 'ใจดี',
            'prefix'        => 'นาย',
            'school_id'     => $school->id,
            'status'        => 'active',
            'staff_code'    => 'T001',
            'created_at'    => now(),
            'updated_at'    => now(),
        ]);

        $this->assertEquals(1, $school->personnel()->count());
    }

    public function test_cannot_delete_school_with_linked_academic_years(): void
    {
        $school = School::factory()->create(['is_default' => false]);
        AcademicYear::create([
            'year_be'   => 2567,
            'status'    => 'open',
            'school_id' => $school->id,
        ]);

        $this->actingAs($this->admin)
            ->delete(route('settings.schools.destroy', $school))
            ->assertRedirect();

        $this->assertDatabaseHas('schools', ['id' => $school->id, 'deleted_at' => null]);
    }

    public function test_linked_data_retains_school_id_after_failed_delete(): void
    {
        $school = School::factory()->create(['is_default' => false]);
        AcademicYear::create([
            'year_be'   => 2567,
            'status'    => 'open',
            'school_id' => $school->id,
        ]);

        $this->actingAs($this->admin)
            ->delete(route('settings.schools.destroy', $school));

        $this->assertDatabaseHas('academic_years', [
            'year_be'   => 2567,
            'school_id' => $school->id,
        ]);
    }
}
