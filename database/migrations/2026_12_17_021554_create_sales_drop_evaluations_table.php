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
        Schema::create('sales_drop_evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->restrictOnDelete();
            $table->date('business_day');
            $table->timestampTz('evaluated_at');
            $table->bigInteger('net_sales');
            $table->bigInteger('baseline_average');
            $table->decimal('ratio', 12, 4)->nullable();
            $table->jsonb('baseline_days');
            $table->string('outcome');

            // At most one evaluation per Store per Business Day.
            $table->unique(['store_id', 'business_day']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sales_drop_evaluations');
    }
};
