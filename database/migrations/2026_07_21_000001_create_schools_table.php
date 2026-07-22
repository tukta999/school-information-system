<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schools', function (Blueprint $table) {
            $table->id();
            $table->string('school_code')->nullable()->comment('รหัสสถานศึกษา');
            $table->string('name_th')->comment('ชื่อสถานศึกษาภาษาไทย');
            $table->string('name_en')->nullable()->comment('ชื่อสถานศึกษาภาษาอังกฤษ');
            $table->string('short_name')->nullable()->comment('ชื่อย่อ');
            $table->string('affiliation')->nullable()->comment('สังกัด');
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('website')->nullable();
            $table->string('logo_path')->nullable()->comment('path ของไฟล์ logo บน disk local');
            $table->boolean('is_active')->default(true)->index();
            $table->boolean('is_default')->default(false)->index();
            $table->foreignId('default_set_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('default_set_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schools');
    }
};
