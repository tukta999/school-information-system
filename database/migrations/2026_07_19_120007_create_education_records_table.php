<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('education_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('personnel_id')->constrained('personnel')->cascadeOnDelete();
            $table->foreignId('degree_level_id')->constrained('degree_levels')->cascadeOnDelete();
            $table->string('qualification_name');
            $table->string('institution_name');
            $table->string('country')->nullable();
            $table->date('graduation_date')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['personnel_id', 'degree_level_id'], 'education_personnel_degree_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('education_records');
    }
};
