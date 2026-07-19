<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('personnel', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->foreignId('employment_type_id')->nullable()->constrained('employment_types')->nullOnDelete();
            $table->string('staff_code')->unique();
            $table->string('prefix');
            $table->string('first_name_th');
            $table->string('last_name_th');
            $table->string('first_name_en')->nullable();
            $table->string('last_name_en')->nullable();
            $table->text('citizen_id_encrypted')->nullable();
            $table->char('citizen_id_hash', 64)->nullable()->unique();
            $table->date('birth_date')->nullable();
            $table->string('gender')->nullable();
            $table->string('phone')->nullable();
            $table->string('official_email')->nullable()->unique();
            $table->date('government_service_start_date')->nullable();
            $table->date('school_start_date')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
            $table->softDeletes();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('personnel');
    }
};
