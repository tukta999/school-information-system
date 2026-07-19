<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_organizational_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('organizational_unit_id')->constrained()->cascadeOnDelete();
            $table->string('responsibility_role');
            $table->timestamps();

            $table->unique(['project_id', 'organizational_unit_id'], 'unique_project_unit');
            $table->index('responsibility_role');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_organizational_units');
    }
};
