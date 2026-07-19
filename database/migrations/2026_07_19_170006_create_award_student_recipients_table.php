<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('award_student_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('award_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_enrollment_id')->constrained()->restrictOnDelete();
            $table->string('student_code');
            $table->string('prefix');
            $table->string('first_name');
            $table->string('last_name');
            $table->string('class_code');
            $table->unsignedSmallInteger('student_number')->nullable();
            $table->timestamps();

            $table->unique(['award_id', 'student_enrollment_id'], 'award_student_recipients_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('award_student_recipients');
    }
};
