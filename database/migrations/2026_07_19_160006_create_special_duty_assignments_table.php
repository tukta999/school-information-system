<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('special_duty_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('special_duty_id')->constrained()->cascadeOnDelete();
            $table->foreignId('personnel_id')->constrained('personnel')->cascadeOnDelete();
            $table->string('duty_role')->nullable();
            $table->timestamps();

            $table->unique(['special_duty_id', 'personnel_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('special_duty_assignments');
    }
};
