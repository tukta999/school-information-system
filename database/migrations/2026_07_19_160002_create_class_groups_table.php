<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('class_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('grade_level');
            $table->unsignedSmallInteger('room_number');
            $table->string('class_code');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['academic_year_id', 'grade_level', 'room_number']);
            $table->unique(['academic_year_id', 'class_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('class_groups');
    }
};
