<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('auction_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('campaign_id')->constrained('fundraising_campaigns')->cascadeOnDelete();

            $table->string('title', 255);
            $table->text('description')->nullable();
            $table->string('image_path')->nullable();

            $table->unsignedInteger('starting_bid_cents');
            $table->unsignedInteger('reserve_price_cents')->nullable();
            $table->unsignedInteger('bid_increment_cents')->default(500);

            $table->unsignedInteger('current_bid_cents')->default(0);

            $table->uuid('winning_bid_id')->nullable();

            $table->enum('status', ['active', 'closed', 'sold', 'unsold'])->default('active');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auction_items');
    }
};
