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
        Schema::create('members', function (Blueprint $table) {
            $table->id();
            $table->string('card_no')->unique();
            $table->string('name');
            $table->string('phone');
            $table->date('join_date');
            $table->foreignId('home_store_id')->constrained('stores')->restrictOnDelete();
            $table->timestampTz('pulled_at');

            $table->index(['home_store_id', 'join_date']);
        });

        // A Member's last purchase: the latest Business Day of their Member Sales at any Store.
        DB::statement("create index sale_lines_member_purchases_index on sale_lines (member_card_no, business_day) where type = 'sale' and member_card_no is not null");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('drop index if exists sale_lines_member_purchases_index');
        Schema::dropIfExists('members');
    }
};
