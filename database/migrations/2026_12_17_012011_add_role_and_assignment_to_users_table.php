<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. Users that exist before this migration become BI Analysts, the
     * Role with no assignment and no Alerts.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('bi_analyst')->index();
            $table->foreignId('assigned_region_id')->nullable()->index()->constrained('regions')->restrictOnDelete();
            $table->foreignId('assigned_store_id')->nullable()->index()->constrained('stores')->restrictOnDelete();
            $table->timestampTz('disabled_at')->nullable();
            $table->timestampTz('last_visited_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('assigned_region_id');
            $table->dropConstrainedForeignId('assigned_store_id');
            $table->dropColumn(['role', 'disabled_at', 'last_visited_at']);
        });
    }
};
