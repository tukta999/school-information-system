<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('file_id')->unique()->constrained()->cascadeOnDelete();
            $table->morphs('attachable');
            $table->string('category');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_cover')->default(false);
            $table->boolean('is_public')->default(false);
            $table->string('title')->nullable();
            $table->timestamps();

            $table->index(['attachable_type', 'attachable_id', 'category']);
            $table->index(['attachable_type', 'attachable_id', 'is_cover']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attachments');
    }
};
