<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('venue_seats', function (Blueprint $table): void {
            // Online holds are now order-bound so checkout completion can safely convert held seats to sold.
            $table->uuid('held_by_order_id')->nullable()->after('held_until');
            $table->index(['held_by_order_id']);
        });
    }

    public function down(): void
    {
        Schema::table('venue_seats', function (Blueprint $table): void {
            $table->dropIndex(['held_by_order_id']);
            $table->dropColumn('held_by_order_id');
        });
    }
};

