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
        Schema::create('scheduled_reports', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('frequency');
            $table->string('coverage_kind');
            $table->foreignId('region_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('store_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();
        });

        DB::statement("alter table scheduled_reports add constraint scheduled_reports_coverage check (((coverage_kind = 'region') = (region_id is not null)) and ((coverage_kind = 'store') = (store_id is not null)))");

        Schema::create('scheduled_report_recipients', function (Blueprint $table) {
            $table->foreignId('scheduled_report_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            $table->primary(['scheduled_report_id', 'user_id']);
        });

        Schema::create('report_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scheduled_report_id')->nullable()->constrained()->nullOnDelete();
            $table->string('report_name');
            $table->string('frequency');
            $table->string('coverage_kind');
            $table->foreignId('region_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('store_id')->nullable()->constrained()->restrictOnDelete();
            $table->date('period_from');
            $table->date('period_to');
            $table->timestampTz('reference_time');
            $table->jsonb('recipients')->default('[]');
            $table->string('status');
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->text('error')->nullable();
            $table->timestampTz('sent_at')->nullable();
            $table->timestampTz('failed_at')->nullable();
            $table->timestampsTz();

            $table->unique(['scheduled_report_id', 'period_from', 'period_to']);
            $table->index('reference_time');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('report_deliveries');
        Schema::dropIfExists('scheduled_report_recipients');
        Schema::dropIfExists('scheduled_reports');
    }
};
