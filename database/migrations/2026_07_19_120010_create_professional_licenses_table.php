<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('professional_licenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('personnel_id')->constrained('personnel')->cascadeOnDelete();
            $table->foreignId('license_type_id')->constrained('license_types')->cascadeOnDelete();
            $table->string('license_number');
            $table->date('issued_date')->nullable();
            $table->date('expiry_date')->nullable();
            $table->string('issuing_authority')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['personnel_id', 'license_type_id'], 'license_personnel_type_idx');
            $table->index('expiry_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('professional_licenses');
    }
};
