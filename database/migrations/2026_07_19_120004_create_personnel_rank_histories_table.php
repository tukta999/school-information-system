<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('personnel_rank_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('personnel_id')->constrained('personnel')->cascadeOnDelete();
            $table->foreignId('academic_rank_id')->constrained('academic_ranks')->cascadeOnDelete();
            $table->date('effective_date');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['personnel_id', 'academic_rank_id', 'effective_date'], 'unique_personnel_rank_date');
            $table->index(['personnel_id', 'effective_date'], 'personnel_rank_date_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('personnel_rank_histories');
    }
};
