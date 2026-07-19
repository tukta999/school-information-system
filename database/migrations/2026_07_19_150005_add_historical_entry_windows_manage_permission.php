<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;

return new class extends Migration
{
    public function up(): void
    {
        // สร้าง Permission ใหม่ - เจตนาไม่มอบให้ Role ใดในขั้นตอนนี้
        // super_admin ได้สิทธิ์นี้ผ่าน Gate::before ใน AppServiceProvider เท่านั้น
        Permission::create([
            'name' => 'historical-entry-windows.manage',
            'guard_name' => 'web',
        ]);
    }

    public function down(): void
    {
        $permission = Permission::where('name', 'historical-entry-windows.manage')->first();
        if ($permission) {
            $permission->delete();
        }
    }
};
