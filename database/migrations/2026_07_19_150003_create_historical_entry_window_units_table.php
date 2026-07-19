<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('historical_entry_window_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('historical_entry_window_id')
                ->constrained(indexName: 'hew_units_window_id_foreign')
                ->cascadeOnDelete();
            $table->foreignId('organizational_unit_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['historical_entry_window_id', 'organizational_unit_id'], 'unique_window_unit');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('historical_entry_window_units');
    }
};
