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
        Schema::table('stores', function (Blueprint $table) {
            $table->timestampTz('last_sales_pull_at')->nullable();
            $table->timestampTz('last_stock_pull_at')->nullable();
            $table->timestampTz('last_members_pull_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            $table->dropColumn(['last_sales_pull_at', 'last_stock_pull_at', 'last_members_pull_at']);
        });
    }
};
