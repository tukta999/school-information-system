<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // สร้าง Permissions
        $permissions = [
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

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        // Permissions พิเศษที่ไม่ sync ให้ Role ใด และให้ super_admin ผ่าน Gate::before เท่านั้น
        Permission::firstOrCreate(['name' => 'academic-years.manage']);
        Permission::firstOrCreate(['name' => 'historical-entry-windows.manage']);
        Permission::firstOrCreate(['name' => 'students.promote']);
        Permission::firstOrCreate(['name' => 'organizational-units.manage']);
        Permission::firstOrCreate(['name' => 'positions.manage']);
        Permission::firstOrCreate(['name' => 'academic-ranks.manage']);
        Permission::firstOrCreate(['name' => 'personnel.manage']);

        // สร้าง Roles และกำหนดสิทธิ์

        // Role: general_user (สิทธิ์อ่านอย่างเดียวแบบคงที่)
        $generalUser = Role::firstOrCreate(['name' => 'general_user']);
        $generalUser->syncPermissions([
            'dashboard.view',
            'reports.view',
            'awards.students.view',
            'awards.school.view',
        ]);

        // Role: staff
        $staff = Role::firstOrCreate(['name' => 'staff']);
        $staff->syncPermissions([
            'dashboard.view',
            'teaching-loads.view-own',
            'teaching-loads.manage-own',
            'special-duties.view-own',
            'students.view',
            'awards.students.view',
            'awards.students.manage-own',
            'awards.school.view',
        ]);

        // Role: executive
        $executive = Role::firstOrCreate(['name' => 'executive']);
        $executive->syncPermissions([
            'dashboard.view',
            'reports.view',
            'reports.export',
            'approvals.view',
            'approvals.approve',
            'teaching-loads.view-all',
            'teaching-loads.approve',
            'special-duties.view-all',
            'students.view',
            'students.export',
            'awards.students.view',
            'awards.school.view',
        ]);

        // Role: admin
        $admin = Role::firstOrCreate(['name' => 'admin']);
        $adminPermissions = collect($permissions)->reject(fn ($p) => $p === 'roles.manage')->all();
        $admin->syncPermissions($adminPermissions);

        // Role: super_admin
        // super_admin จะได้รับสิทธิ์ทั้งหมดผ่าน Gate::before ใน AppServiceProvider
        Role::firstOrCreate(['name' => 'super_admin']);
    }
}
