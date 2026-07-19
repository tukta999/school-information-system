<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->restrictOnDelete();
            $table->foreignId('academic_year_id')->constrained()->restrictOnDelete();
            $table->foreignId('class_group_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('student_number')->nullable();
            $table->string('status')->default('enrolled');
            $table->string('prefix_snapshot');
            $table->string('first_name_snapshot');
            $table->string('last_name_snapshot');
            $table->timestamps();

            $table->unique(['student_id', 'academic_year_id'], 'student_enrollments_student_year_unique');
            $table->unique(['academic_year_id', 'class_group_id', 'student_number'], 'student_enrollments_year_class_number_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_enrollments');
    }
};
