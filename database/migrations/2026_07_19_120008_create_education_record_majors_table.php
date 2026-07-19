<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('education_record_majors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('education_record_id')->constrained('education_records')->cascadeOnDelete();
            $table->foreignId('major_id')->constrained('majors')->cascadeOnDelete();
            $table->string('major_type');
            $table->timestamps();

            $table->unique(['education_record_id', 'major_id', 'major_type'], 'unique_education_major_type');
            $table->index(['education_record_id', 'major_type'], 'education_major_type_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('education_record_majors');
    }
};
