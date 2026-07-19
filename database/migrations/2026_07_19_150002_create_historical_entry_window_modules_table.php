<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('historical_entry_window_modules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('historical_entry_window_id')
                ->constrained(indexName: 'hew_modules_window_id_foreign')
                ->cascadeOnDelete();
            $table->string('module');
            $table->timestamps();

            $table->unique(['historical_entry_window_id', 'module'], 'unique_window_module');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('historical_entry_window_modules');
    }
};
