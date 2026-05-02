<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('auction_bids', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('item_id')->constrained('auction_items')->cascadeOnDelete();
            $table->foreignUuid('attendee_id')->constrained('attendees')->cascadeOnDelete();

            $table->unsignedInteger('amount_cents');
            $table->boolean('is_winning')->default(false);

            $table->index('item_id');
            $table->timestamp('bid_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auction_bids');
    }
};
