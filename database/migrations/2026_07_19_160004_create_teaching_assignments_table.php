<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teaching_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teaching_load_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->nullable()->constrained()->nullOnDelete();
            $table->string('subject_code');
            $table->string('subject_name');
            $table->foreignId('class_group_id')->constrained();
            $table->unsignedSmallInteger('periods_per_week');
            $table->unsignedSmallInteger('minutes_per_period');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['teaching_load_id', 'subject_code', 'class_group_id'], 'teaching_assignments_load_subject_class_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teaching_assignments');
    }
};
