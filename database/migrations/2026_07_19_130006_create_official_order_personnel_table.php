<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('official_order_personnel', function (Blueprint $table) {
            $table->id();
            $table->foreignId('official_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('personnel_id')->constrained('personnel')->cascadeOnDelete();
            $table->string('duty_role')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['official_order_id', 'personnel_id', 'duty_role'], 'unique_order_personnel_role');
            $table->index(['personnel_id', 'official_order_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('official_order_personnel');
    }
};
