<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->string('gender', 20)->default('unspecified')->after('prefix');
        });

        Schema::table('student_enrollments', function (Blueprint $table) {
            $table->string('gender_snapshot', 20)->default('unspecified')->after('prefix_snapshot');
            $table->index(['academic_year_id', 'gender_snapshot'], 'student_enrollments_year_gender_idx');
        });

        $inferGender = static function (?string $prefix): string {
            $normalized = preg_replace('/[\s.]+/u', '', mb_strtolower(trim((string) $prefix))) ?? '';

            return match ($normalized) {
                'เด็กชาย', 'ดช', 'นาย', 'ชาย', 'สามเณร', 'พระ', 'พระภิกษุ' => 'male',
                'เด็กหญิง', 'ดญ', 'นางสาว', 'นส', 'นาง', 'หญิง' => 'female',
                default => 'unspecified',
            };
        };

        DB::table('students')
            ->select(['id', 'prefix'])
            ->orderBy('id')
            ->chunkById(500, function ($students) use ($inferGender) {
                foreach ($students as $student) {
                    DB::table('students')
                        ->where('id', $student->id)
                        ->update(['gender' => $inferGender($student->prefix)]);
                }
            });

        DB::table('student_enrollments')
            ->select(['id', 'prefix_snapshot'])
            ->orderBy('id')
            ->chunkById(500, function ($enrollments) use ($inferGender) {
                foreach ($enrollments as $enrollment) {
                    DB::table('student_enrollments')
                        ->where('id', $enrollment->id)
                        ->update(['gender_snapshot' => $inferGender($enrollment->prefix_snapshot)]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('student_enrollments', function (Blueprint $table) {
            $table->dropIndex('student_enrollments_year_gender_idx');
            $table->dropColumn('gender_snapshot');
        });

        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn('gender');
        });
    }
};
