<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('official_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_term_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('order_number');
            $table->string('title');
            $table->string('order_type');
            $table->date('issued_date');
            $table->string('issuer_name')->nullable();
            $table->string('status')->default('active');
            $table->text('details')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['academic_year_id', 'order_number']);
            $table->index('order_type');
            $table->index('status');
            $table->index('issued_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('official_orders');
    }
};
