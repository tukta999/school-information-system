<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * เพิ่ม school_id บน Root Entities ที่ไม่ได้อยู่ภายใต้ academic_year
 * academic_years เป็น root หลัก — entities อื่น ๆ (projects, awards, class_groups ฯลฯ)
 * หา school ผ่าน academic_year_id → academic_years.school_id
 *
 * ตารางที่ได้รับ school_id โดยตรง:
 *   - academic_years  (root หลัก)
 *   - organizational_units  (โครงสร้างหน่วยงาน ไม่ได้อยู่ใต้ academic_year)
 *   - personnel  (บุคลากร ไม่ได้อยู่ใต้ academic_year)
 *
 * ทุก column เป็น NULLABLE เพื่อ backward compatibility
 * Backfill ทำผ่าน SchoolSeeder หลัง migrate ครั้งแรก
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('academic_years', function (Blueprint $table) {
            $table->foreignId('school_id')
                ->nullable()
                ->after('id')
                ->constrained('schools')
                ->restrictOnDelete()
                ->comment('สถานศึกษาที่ปีการศึกษานี้สังกัด');

            $table->index('school_id', 'academic_years_school_id_idx');
        });

        Schema::table('organizational_units', function (Blueprint $table) {
            $table->foreignId('school_id')
                ->nullable()
                ->after('id')
                ->constrained('schools')
                ->restrictOnDelete()
                ->comment('สถานศึกษาที่หน่วยงานนี้สังกัด');

            $table->index('school_id', 'org_units_school_id_idx');
        });

        Schema::table('personnel', function (Blueprint $table) {
            $table->foreignId('school_id')
                ->nullable()
                ->after('id')
                ->constrained('schools')
                ->restrictOnDelete()
                ->comment('สถานศึกษาที่บุคลากรนี้สังกัด');

            $table->index('school_id', 'personnel_school_id_idx');
        });

        // ─── หา Default School หรือสร้างจาก config ──────────────────────────
        $defaultSchool = DB::table('schools')
            ->where('is_default', true)
            ->where('is_active', true)
            ->whereNull('deleted_at')
            ->first();

        if (! $defaultSchool) {
            $schoolId = DB::table('schools')->insertGetId([
                'name_th'    => config('school.name', 'โรงเรียน'),
                'is_active'  => true,
                'is_default' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            $schoolId = $defaultSchool->id;
        }

        // ─── Backfill ข้อมูลเดิมที่ยังไม่มี school_id ────────────────────────
        DB::table('academic_years')->whereNull('school_id')->update(['school_id' => $schoolId]);
        DB::table('organizational_units')->whereNull('school_id')->update(['school_id' => $schoolId]);
        DB::table('personnel')->whereNull('school_id')->update(['school_id' => $schoolId]);

        // ─── ตรวจสอบว่าไม่มี null เหลืออยู่ ─────────────────────────────────
        foreach (['academic_years', 'organizational_units', 'personnel'] as $tbl) {
            $nullCount = DB::table($tbl)->whereNull('school_id')->count();
            if ($nullCount > 0) {
                throw new \RuntimeException(
                    "Backfill failed: {$nullCount} row(s) in '{$tbl}' still have null school_id."
                );
            }
        }
    }

    public function down(): void
    {
        Schema::table('personnel', function (Blueprint $table) {
            $table->dropForeign(['school_id']);
            $table->dropIndex('personnel_school_id_idx');
            $table->dropColumn('school_id');
        });

        Schema::table('organizational_units', function (Blueprint $table) {
            $table->dropForeign(['school_id']);
            $table->dropIndex('org_units_school_id_idx');
            $table->dropColumn('school_id');
        });

        Schema::table('academic_years', function (Blueprint $table) {
            $table->dropForeign(['school_id']);
            $table->dropIndex('academic_years_school_id_idx');
            $table->dropColumn('school_id');
        });
    }
};
