<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('student_enrollments')->whereNull('student_number')->exists()) {
            throw new RuntimeException('Cannot require student_number while null enrollment values still exist.');
        }

        Schema::table('student_enrollments', function (Blueprint $table) {
            $table->unsignedSmallInteger('student_number')->nullable(false)->change();
        });

        Schema::table('student_import_batches', function (Blueprint $table) {
            $table->string('import_mode')->default('upsert')->after('academic_year_id');
            $table->unsignedTinyInteger('result_metrics_version')->default(1)->after('import_mode');
            $table->unsignedInteger('updated_students')->default(0)->after('new_students');
            $table->unsignedInteger('created_enrollments')->default(0)->after('updated_students');

            $table->index(['academic_year_id', 'import_mode'], 'student_import_batches_year_mode_idx');
        });
    }

    public function down(): void
    {
        Schema::table('student_import_batches', function (Blueprint $table) {
            $table->dropIndex('student_import_batches_year_mode_idx');
            $table->dropColumn(['import_mode', 'result_metrics_version', 'updated_students', 'created_enrollments']);
        });

        Schema::table('student_enrollments', function (Blueprint $table) {
            $table->unsignedSmallInteger('student_number')->nullable()->change();
        });
    }
};
