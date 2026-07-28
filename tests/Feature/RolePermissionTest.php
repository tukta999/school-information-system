<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RolePermissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // รัน RolePermissionSeeder
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_all_roles_are_created(): void
    {
        $expectedRoles = ['super_admin', 'admin', 'executive', 'staff', 'general_user'];

        foreach ($expectedRoles as $roleName) {
            $this->assertDatabaseHas('roles', ['name' => $roleName]);
        }

        $this->assertEquals(5, Role::count());
    }

    public function test_all_permissions_are_created(): void
    {
        $expectedPermissions = [
            'dashboard.view',
            'users.view',
            'users.create',
            'users.update',
            'users.disable',
            'roles.manage',
            'settings.manage',
            'audit.view',
            'reports.view',
            'reports.export',
            'approvals.view',
            'approvals.approve',
            'academic-years.attachments.override',
            'teaching-loads.view-own',
            'teaching-loads.manage-own',
            'teaching-loads.view-all',
            'teaching-loads.manage-all',
            'teaching-loads.approve',
            'special-duties.view-own',
            'special-duties.view-all',
            'special-duties.manage',
            'students.view',
            'students.manage',
            'students.import',
            'students.export',
            'awards.students.view',
            'awards.students.manage-own',
            'awards.students.manage-all',
            'awards.school.view',
            'awards.school.manage-own',
            'awards.school.manage-all',
            'awards.school.approve',
            'schools.view',
            'schools.manage',
        ];

        foreach ($expectedPermissions as $permissionName) {
            $this->assertDatabaseHas('permissions', ['name' => $permissionName]);
        }

        $this->assertDatabaseHas('permissions', ['name' => 'academic-years.manage']);
        $this->assertDatabaseHas('permissions', ['name' => 'historical-entry-windows.manage']);
        $this->assertDatabaseHas('permissions', ['name' => 'students.promote']);
        $this->assertDatabaseHas('permissions', ['name' => 'organizational-units.manage']);
        $this->assertDatabaseHas('permissions', ['name' => 'positions.manage']);
        $this->assertDatabaseHas('permissions', ['name' => 'academic-ranks.manage']);
        $this->assertDatabaseHas('permissions', ['name' => 'personnel.manage']);
        $this->assertEquals(41, Permission::count());
    }

    public function test_staff_has_correct_permissions(): void
    {
        $staff = Role::findByName('staff');

        $this->assertTrue($staff->hasPermissionTo('dashboard.view'));
        $this->assertTrue($staff->hasPermissionTo('teaching-loads.view-own'));
        $this->assertTrue($staff->hasPermissionTo('teaching-loads.manage-own'));
        $this->assertTrue($staff->hasPermissionTo('special-duties.view-own'));
        $this->assertTrue($staff->hasPermissionTo('students.view'));
        $this->assertTrue($staff->hasPermissionTo('awards.students.view'));
        $this->assertTrue($staff->hasPermissionTo('awards.students.manage-own'));
        $this->assertTrue($staff->hasPermissionTo('awards.school.view'));
        $this->assertFalse($staff->hasPermissionTo('awards.school.manage-own'));

        $this->assertFalse($staff->hasPermissionTo('users.view'));
        $this->assertFalse($staff->hasPermissionTo('reports.view'));
        $this->assertFalse($staff->hasPermissionTo('teaching-loads.view-all'));
        $this->assertFalse($staff->hasPermissionTo('teaching-loads.approve'));
        $this->assertFalse($staff->hasPermissionTo('special-duties.view-all'));
        $this->assertFalse($staff->hasPermissionTo('special-duties.manage'));
        $this->assertFalse($staff->hasPermissionTo('students.manage'));
        $this->assertFalse($staff->hasPermissionTo('students.import'));
        $this->assertFalse($staff->hasPermissionTo('awards.students.manage-all'));
        $this->assertFalse($staff->hasPermissionTo('awards.school.manage-all'));
        $this->assertFalse($staff->hasPermissionTo('awards.school.approve'));

        $this->assertEquals(8, $staff->permissions->count());
    }

    public function test_general_user_has_only_the_four_read_only_permissions(): void
    {
        $generalUser = Role::findByName('general_user');

        $this->assertEqualsCanonicalizing([
            'dashboard.view',
            'reports.view',
            'awards.students.view',
            'awards.school.view',
        ], $generalUser->permissions->pluck('name')->all());
    }

    public function test_executive_has_correct_permissions(): void
    {
        $executive = Role::findByName('executive');

        $this->assertTrue($executive->hasPermissionTo('dashboard.view'));
        $this->assertTrue($executive->hasPermissionTo('reports.view'));
        $this->assertTrue($executive->hasPermissionTo('reports.export'));
        $this->assertTrue($executive->hasPermissionTo('approvals.view'));
        $this->assertTrue($executive->hasPermissionTo('approvals.approve'));
        $this->assertTrue($executive->hasPermissionTo('teaching-loads.view-all'));
        $this->assertTrue($executive->hasPermissionTo('teaching-loads.approve'));
        $this->assertTrue($executive->hasPermissionTo('special-duties.view-all'));
        $this->assertTrue($executive->hasPermissionTo('students.view'));
        $this->assertTrue($executive->hasPermissionTo('students.export'));
        $this->assertTrue($executive->hasPermissionTo('awards.students.view'));
        $this->assertTrue($executive->hasPermissionTo('awards.school.view'));

        $this->assertFalse($executive->hasPermissionTo('users.create'));
        $this->assertFalse($executive->hasPermissionTo('roles.manage'));
        $this->assertFalse($executive->hasPermissionTo('teaching-loads.manage-own'));
        $this->assertFalse($executive->hasPermissionTo('teaching-loads.manage-all'));
        $this->assertFalse($executive->hasPermissionTo('special-duties.manage'));
        $this->assertFalse($executive->hasPermissionTo('students.manage'));
        $this->assertFalse($executive->hasPermissionTo('students.import'));
        $this->assertFalse($executive->hasPermissionTo('awards.students.manage-own'));
        $this->assertFalse($executive->hasPermissionTo('awards.school.manage-own'));
        $this->assertFalse($executive->hasPermissionTo('awards.school.approve'));

        $this->assertEquals(12, $executive->permissions->count());
    }

    public function test_admin_has_all_permissions_except_roles_manage(): void
    {
        $admin = Role::findByName('admin');

        $this->assertTrue($admin->hasPermissionTo('dashboard.view'));
        $this->assertTrue($admin->hasPermissionTo('users.view'));
        $this->assertTrue($admin->hasPermissionTo('users.create'));
        $this->assertTrue($admin->hasPermissionTo('settings.manage'));
        $this->assertTrue($admin->hasPermissionTo('audit.view'));
        $this->assertTrue($admin->hasPermissionTo('academic-years.attachments.override'));
        $this->assertTrue($admin->hasPermissionTo('teaching-loads.manage-all'));
        $this->assertTrue($admin->hasPermissionTo('teaching-loads.approve'));
        $this->assertTrue($admin->hasPermissionTo('special-duties.manage'));
        $this->assertTrue($admin->hasPermissionTo('students.view'));
        $this->assertTrue($admin->hasPermissionTo('students.manage'));
        $this->assertTrue($admin->hasPermissionTo('students.import'));
        $this->assertTrue($admin->hasPermissionTo('students.export'));
        $this->assertTrue($admin->hasPermissionTo('awards.students.manage-all'));
        $this->assertTrue($admin->hasPermissionTo('awards.school.manage-all'));
        $this->assertTrue($admin->hasPermissionTo('awards.school.approve'));

        $this->assertFalse($admin->hasPermissionTo('roles.manage'));
        $this->assertFalse($admin->hasPermissionTo('academic-years.manage'));
        $this->assertFalse($admin->hasPermissionTo('historical-entry-windows.manage'));
        $this->assertFalse($admin->hasPermissionTo('students.promote'));
        $this->assertFalse($admin->hasPermissionTo('organizational-units.manage'));
        $this->assertFalse($admin->hasPermissionTo('positions.manage'));
        $this->assertFalse($admin->hasPermissionTo('academic-ranks.manage'));

        $this->assertEquals(33, $admin->permissions->count());
    }

    public function test_super_admin_role_exists_but_has_no_direct_permissions(): void
    {
        $superAdmin = Role::findByName('super_admin');

        // super_admin ไม่มี permission ที่กำหนดโดยตรง
        $this->assertEquals(0, $superAdmin->permissions->count());
    }

    public function test_super_admin_can_access_all_permissions_via_gate(): void
    {
        $user = User::factory()->create();
        $user->assignRole('super_admin');

        // ตรวจสอบผ่าน Gate
        $this->assertTrue($user->can('dashboard.view'));
        $this->assertTrue($user->can('users.view'));
        $this->assertTrue($user->can('users.create'));
        $this->assertTrue($user->can('roles.manage'));
        $this->assertTrue($user->can('settings.manage'));
        $this->assertTrue($user->can('audit.view'));
        $this->assertTrue($user->can('reports.export'));
        $this->assertTrue($user->can('approvals.approve'));
        $this->assertTrue($user->can('academic-years.manage'));
        $this->assertTrue($user->can('historical-entry-windows.manage'));
        $this->assertTrue($user->can('students.promote'));
        $this->assertTrue($user->can('organizational-units.manage'));
        $this->assertTrue($user->can('positions.manage'));
        $this->assertTrue($user->can('academic-ranks.manage'));

        // ทดสอบ permission ที่ไม่มีอยู่จริง - super_admin ควรผ่านได้ทั้งหมด
        $this->assertTrue($user->can('any.permission'));
        $this->assertTrue($user->can('non.existent.permission'));
    }

    public function test_staff_user_cannot_access_admin_permissions(): void
    {
        $user = User::factory()->create();
        $user->assignRole('staff');

        $this->assertTrue($user->can('dashboard.view'));
        $this->assertFalse($user->can('users.view'));
        $this->assertFalse($user->can('users.create'));
        $this->assertFalse($user->can('roles.manage'));
    }

    public function test_executive_user_can_approve_but_cannot_manage_users(): void
    {
        $user = User::factory()->create();
        $user->assignRole('executive');

        $this->assertTrue($user->can('approvals.approve'));
        $this->assertTrue($user->can('reports.export'));

        $this->assertFalse($user->can('users.create'));
        $this->assertFalse($user->can('users.update'));
        $this->assertFalse($user->can('roles.manage'));
    }

    public function test_admin_user_can_manage_users_but_not_roles(): void
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        $this->assertTrue($user->can('users.view'));
        $this->assertTrue($user->can('users.create'));
        $this->assertTrue($user->can('users.update'));
        $this->assertTrue($user->can('settings.manage'));

        $this->assertFalse($user->can('roles.manage'));
    }

    public function test_seeder_can_run_multiple_times_without_duplicates(): void
    {
        // รัน seeder อีกครั้ง
        $this->seed(RolePermissionSeeder::class);

        // ตรวจสอบว่าไม่มีข้อมูลซ้ำ
        $this->assertEquals(5, Role::count());
        $this->assertEquals(41, Permission::count());

        // ตรวจสอบว่าสิทธิ์ยังคงถูกต้อง
        $staff = Role::findByName('staff');
        $this->assertEquals(8, $staff->permissions->count());

        $admin = Role::findByName('admin');
        $this->assertEquals(33, $admin->permissions->count());

        $generalUser = Role::findByName('general_user');
        $this->assertEquals(4, $generalUser->permissions->count());
    }

    public function test_user_can_have_multiple_roles(): void
    {
        $user = User::factory()->create();
        $user->assignRole(['staff', 'executive']);

        $this->assertTrue($user->hasRole('staff'));
        $this->assertTrue($user->hasRole('executive'));

        // ควรมีสิทธิ์รวมจากทั้งสอง role
        $this->assertTrue($user->can('dashboard.view'));
        $this->assertTrue($user->can('reports.view'));
        $this->assertTrue($user->can('approvals.approve'));
    }
}
