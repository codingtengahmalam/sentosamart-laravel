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
        Schema::create('late_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->restrictOnDelete();
            $table->timestampTz('started_at');
            $table->timestampTz('last_success_at')->nullable();
            $table->timestampTz('ended_at')->nullable();

            $table->index(['store_id', 'started_at']);
            $table->index('started_at');
        });

        // At most one open Late Period per Store.
        DB::statement('create unique index late_periods_one_open_unique on late_periods (store_id) where ended_at is null');

        Schema::table('alerts', function (Blueprint $table) {
            $table->foreignId('late_period_id')->nullable()->after('stockout_id')->constrained()->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('alerts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('late_period_id');
        });

        Schema::dropIfExists('late_periods');
    }
};
