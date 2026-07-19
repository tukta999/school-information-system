<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_term_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('code')->nullable();
            $table->string('name');
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->string('venue')->nullable();
            $table->string('status')->default('draft');
            $table->text('details')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('status');
            $table->index(['project_id', 'academic_term_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activities');
    }
};
