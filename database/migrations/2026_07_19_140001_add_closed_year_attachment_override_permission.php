<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        // สร้าง Permission ใหม่
        $permission = Permission::create([
            'name' => 'academic-years.attachments.override',
            'guard_name' => 'web',
        ]);

        // มอบ Permission ให้ Role admin
        $adminRole = Role::where('name', 'admin')->first();
        if ($adminRole) {
            $adminRole->givePermissionTo($permission);
        }
    }

    public function down(): void
    {
        $permission = Permission::where('name', 'academic-years.attachments.override')->first();
        if ($permission) {
            $permission->delete();
        }
    }
};
