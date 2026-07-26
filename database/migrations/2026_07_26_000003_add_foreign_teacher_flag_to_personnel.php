<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('personnel', function (Blueprint $table) {
            $table->boolean('is_foreign_teacher')
                ->default(false)
                ->after('employment_status')
                ->index();
        });
    }

    public function down(): void
    {
        Schema::table('personnel', function (Blueprint $table) {
            $table->dropIndex(['is_foreign_teacher']);
            $table->dropColumn('is_foreign_teacher');
        });
    }
};
