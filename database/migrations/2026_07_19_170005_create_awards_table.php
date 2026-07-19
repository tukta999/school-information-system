<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('awards', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('academic_year_id')->constrained()->restrictOnDelete();
            $table->string('award_type');
            $table->string('title');
            $table->string('category')->nullable();
            $table->string('competition_name')->nullable();
            $table->string('award_level');
            $table->string('award_level_other')->nullable();
            $table->string('result')->nullable();
            $table->string('organizer')->nullable();
            $table->date('award_date');
            $table->string('venue')->nullable();
            $table->string('school_name_snapshot')->nullable();
            $table->foreignId('organizational_unit_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('activity_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('official_order_id')->nullable()->constrained()->nullOnDelete();
            $table->text('description')->nullable();
            $table->text('notes')->nullable();
            $table->string('status');
            $table->dateTime('published_at')->nullable();
            $table->dateTime('submitted_at')->nullable();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('approved_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('rejected_at')->nullable();
            $table->foreignId('rejected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('rejection_reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('academic_year_id', 'awards_academic_year_id_idx');
            $table->index('award_type', 'awards_award_type_idx');
            $table->index('status', 'awards_status_idx');
            $table->index('award_level', 'awards_award_level_idx');
            $table->index('award_date', 'awards_award_date_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('awards');
    }
};
