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
        Schema::create('alerts', function (Blueprint $table) {
            $table->id();
            $table->string('kind');
            $table->string('occurrence')->unique();
            $table->foreignId('store_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('stockout_id')->nullable()->constrained()->restrictOnDelete();
            $table->timestampTz('occurred_at');
            $table->jsonb('details')->default('{}');
            $table->timestampsTz();

            $table->index(['store_id', 'occurred_at']);
            $table->index(['kind', 'occurred_at']);
        });

        Schema::create('alert_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('alert_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->timestampTz('sent_at')->nullable();
            $table->text('error')->nullable();
            $table->timestampsTz();

            $table->unique(['alert_id', 'user_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('alert_recipients');
        Schema::dropIfExists('alerts');
    }
};
