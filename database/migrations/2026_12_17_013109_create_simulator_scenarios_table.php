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
        Schema::create('simulator_scenarios', function (Blueprint $table) {
            $table->id();
            $table->string('store_code')->unique();
            $table->boolean('not_responding')->default(false);
            $table->jsonb('out_of_stock_product_codes')->default('[]');
            $table->date('sales_drop_business_day')->nullable();
            $table->decimal('sales_drop_multiplier', 4, 3)->nullable();
            $table->timestampsTz();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('simulator_scenarios');
    }
};
