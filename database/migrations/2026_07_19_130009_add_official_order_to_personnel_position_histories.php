<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('personnel_position_histories', function (Blueprint $table) {
            $table->foreignId('official_order_id')->nullable()->after('personnel_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('personnel_position_histories', function (Blueprint $table) {
            $table->dropForeign(['official_order_id']);
            $table->dropColumn('official_order_id');
        });
    }
};
