<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const CODES = [
        'CIVIL_SERVANT',
        'GOVERNMENT_EMPLOYEE',
        'PERMANENT_EMPLOYEE',
        'TEMPORARY_EMPLOYEE',
        'CONTRACTOR',
        'OTHER',
    ];

    public function up(): void
    {
        $now = now();

        DB::table('employment_types')->insertOrIgnore([
            [
                'code' => 'CIVIL_SERVANT',
                'name_th' => 'ข้าราชการครูและบุคลากรทางการศึกษา',
                'is_active' => true,
                'sort_order' => 10,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'GOVERNMENT_EMPLOYEE',
                'name_th' => 'พนักงานราชการ',
                'is_active' => true,
                'sort_order' => 20,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'PERMANENT_EMPLOYEE',
                'name_th' => 'ลูกจ้างประจำ',
                'is_active' => true,
                'sort_order' => 30,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'TEMPORARY_EMPLOYEE',
                'name_th' => 'ลูกจ้างชั่วคราว / ครูอัตราจ้าง',
                'is_active' => true,
                'sort_order' => 40,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'CONTRACTOR',
                'name_th' => 'จ้างเหมาบริการ',
                'is_active' => true,
                'sort_order' => 50,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'OTHER',
                'name_th' => 'อื่น ๆ',
                'is_active' => true,
                'sort_order' => 90,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    public function down(): void
    {
        DB::table('employment_types')
            ->whereIn('code', self::CODES)
            ->whereNotIn('id', function ($query) {
                $query->select('employment_type_id')
                    ->from('personnel')
                    ->whereNotNull('employment_type_id');
            })
            ->delete();
    }
};
