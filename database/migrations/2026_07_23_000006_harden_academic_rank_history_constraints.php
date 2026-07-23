<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('personnel_rank_histories', function (Blueprint $table) {
            $table->dropForeign(['academic_rank_id']);
            $table->dropUnique('unique_personnel_rank_date');
        });

        Schema::table('personnel_rank_histories', function (Blueprint $table) {
            $table->foreign('academic_rank_id')
                ->references('id')
                ->on('academic_ranks')
                ->restrictOnDelete();
            $table->unique(
                ['personnel_id', 'effective_date'],
                'unique_personnel_rank_effective_date',
            );
        });
    }

    public function down(): void
    {
        Schema::table('personnel_rank_histories', function (Blueprint $table) {
            $table->dropForeign(['academic_rank_id']);
            $table->dropUnique('unique_personnel_rank_effective_date');
        });

        Schema::table('personnel_rank_histories', function (Blueprint $table) {
            $table->foreign('academic_rank_id')
                ->references('id')
                ->on('academic_ranks')
                ->cascadeOnDelete();
            $table->unique(
                ['personnel_id', 'academic_rank_id', 'effective_date'],
                'unique_personnel_rank_date',
            );
        });
    }
};
