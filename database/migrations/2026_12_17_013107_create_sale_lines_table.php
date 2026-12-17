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
        Schema::create('sale_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->restrictOnDelete();
            $table->string('transaction_no');
            $table->unsignedInteger('line_no');
            $table->timestampTz('sold_at');
            $table->date('business_day');
            $table->string('type');
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->integer('quantity');
            $table->bigInteger('net_amount');
            $table->string('member_card_no')->nullable();

            $table->unique(['store_id', 'transaction_no', 'line_no']);
            $table->index(['store_id', 'business_day']);
            $table->index(['store_id', 'sold_at']);
            $table->index('business_day');
            $table->index('member_card_no');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sale_lines');
    }
};
