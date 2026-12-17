<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('stock_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->string('batch_no');
            $table->unsignedInteger('quantity');
            $table->date('expiry_date');

            $table->unique(['store_id', 'product_id', 'batch_no']);
            $table->index('expiry_date');
        });

        Schema::create('stock_observations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pull_id')->constrained()->restrictOnDelete();
            $table->foreignId('store_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->timestampTz('observed_at');
            $table->unsignedInteger('quantity');

            $table->unique(['pull_id', 'product_id']);
            $table->index(['store_id', 'product_id', 'observed_at']);
        });

        Schema::create('carried_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->timestampTz('first_carried_at');

            $table->unique(['store_id', 'product_id']);
        });

        Schema::create('stockouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->timestampTz('started_at');
            $table->timestampTz('ended_at')->nullable();

            $table->index(['store_id', 'started_at']);
            $table->index('started_at');
        });

        // At most one open Stockout per Store and product.
        DB::statement('create unique index stockouts_one_open_unique on stockouts (store_id, product_id) where ended_at is null');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stockouts');
        Schema::dropIfExists('carried_products');
        Schema::dropIfExists('stock_observations');
        Schema::dropIfExists('stock_batches');
    }
};
