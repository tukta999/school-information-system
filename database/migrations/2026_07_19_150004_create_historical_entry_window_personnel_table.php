<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('historical_entry_window_personnel', function (Blueprint $table) {
            $table->id();
            $table->foreignId('historical_entry_window_id')
                ->constrained(indexName: 'hew_personnel_window_id_foreign')
                ->cascadeOnDelete();
            $table->foreignId('personnel_id')->constrained('personnel')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['historical_entry_window_id', 'personnel_id'], 'unique_window_personnel');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('historical_entry_window_personnel');
    }
};
