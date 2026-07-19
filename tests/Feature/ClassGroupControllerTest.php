<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\ClassGroup;
use App\Models\HistoricalEntryWindow;
use App\Models\Personnel;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClassGroupControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    public function test_admin_can_list_class_groups_for_year(): void
    {
        $admin = $this->userWithRole('admin');
        $year = AcademicYear::factory()->open()->create();
        $classGroup = ClassGroup::factory()->create([
            'academic_year_id' => $year->id,
            'grade_level' => 1,
            'room_number' => 1,
        ]);

        $response = $this->actingAs($admin)
            ->getJson(route('students.class-groups.index', ['academic_year_id' => $year->id]));

        $response->assertOk();
        $response->assertJsonFragment([
            'id' => $classGroup->id,
            'class_code' => '101',
            'display_name' => 'ม.1/1',
        ]);
    }

    public function test_staff_cannot_list_class_groups(): void
    {
        $staff = $this->userWithRole('staff');
        $year = AcademicYear::factory()->open()->create();

        $response = $this->actingAs($staff)
            ->getJson(route('students.class-groups.index', ['academic_year_id' => $year->id]));

        $response->assertForbidden();
    }

    public function test_admin_can_create_class_group_in_open_year(): void
    {
        $admin = $this->userWithRole('admin');
        $year = AcademicYear::factory()->open()->create();

        $response = $this->actingAs($admin)->postJson(route('students.class-groups.store'), [
            'academic_year_id' => $year->id,
            'grade_level' => 3,
            'room_number' => 2,
        ]);

        $response->assertCreated();
        $response->assertJsonFragment(['class_code' => '302', 'display_name' => 'ม.3/2']);
        $this->assertDatabaseHas('class_groups', [
            'academic_year_id' => $year->id,
            'grade_level' => 3,
            'room_number' => 2,
        ]);
    }

    public function test_create_rejects_duplicate_class_group_in_same_year(): void
    {
        $admin = $this->userWithRole('admin');
        $year = AcademicYear::factory()->open()->create();
        ClassGroup::factory()->create([
            'academic_year_id' => $year->id,
            'grade_level' => 1,
            'room_number' => 1,
        ]);

        $response = $this->actingAs($admin)->postJson(route('students.class-groups.store'), [
            'academic_year_id' => $year->id,
            'grade_level' => 1,
            'room_number' => 1,
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('room_number');
        $response->assertJsonFragment(['ห้องเรียนนี้มีอยู่แล้วในปีการศึกษาที่เลือก']);
    }

    public function test_duplicate_class_group_returns_html_redirect_for_non_json_request(): void
    {
        $admin = $this->userWithRole('admin');
        $year = AcademicYear::factory()->open()->create();
        ClassGroup::factory()->create([
            'academic_year_id' => $year->id,
            'grade_level' => 1,
            'room_number' => 1,
        ]);

        $response = $this->actingAs($admin)->post(route('students.class-groups.store'), [
            'academic_year_id' => $year->id,
            'grade_level' => 1,
            'room_number' => 1,
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors('room_number');
    }

    public function test_staff_cannot_create_class_group(): void
    {
        $staff = $this->userWithRole('staff');
        $year = AcademicYear::factory()->open()->create();

        $response = $this->actingAs($staff)->postJson(route('students.class-groups.store'), [
            'academic_year_id' => $year->id,
            'grade_level' => 1,
            'room_number' => 1,
        ]);

        $response->assertForbidden();
    }

    public function test_cannot_create_class_group_in_closed_year_without_window(): void
    {
        $admin = $this->userWithRole('admin');
        $year = AcademicYear::factory()->closed()->create();

        $response = $this->actingAs($admin)->postJson(route('students.class-groups.store'), [
            'academic_year_id' => $year->id,
            'grade_level' => 1,
            'room_number' => 1,
        ]);

        $response->assertForbidden();
        $this->assertDatabaseMissing('class_groups', [
            'academic_year_id' => $year->id,
            'grade_level' => 1,
            'room_number' => 1,
        ]);
    }

    public function test_can_create_class_group_in_closed_year_with_active_window(): void
    {
        $admin = $this->userWithRole('admin');
        Personnel::factory()->create(['user_id' => $admin->id]);
        $year = AcademicYear::factory()->closed()->create();

        $window = HistoricalEntryWindow::factory()->create(['academic_year_id' => $year->id]);
        $window->modules()->create(['module' => 'students']);

        $response = $this->actingAs($admin)->postJson(route('students.class-groups.store'), [
            'academic_year_id' => $year->id,
            'grade_level' => 1,
            'room_number' => 1,
        ]);

        $response->assertCreated();
        $this->assertDatabaseHas('class_groups', [
            'academic_year_id' => $year->id,
            'grade_level' => 1,
            'room_number' => 1,
        ]);
    }
}
