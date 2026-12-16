<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('pulls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->restrictOnDelete();
            $table->string('kind');
            $table->timestampTz('reference_time');
            $table->string('outcome');
            $table->text('error')->nullable();
            $table->unsignedInteger('record_count')->default(0);
            $table->timestampsTz();

            $table->index(['store_id', 'kind', 'reference_time']);
            $table->index(['kind', 'reference_time']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pulls');
    }
};
