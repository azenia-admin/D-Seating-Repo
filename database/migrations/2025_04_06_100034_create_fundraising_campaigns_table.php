<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fundraising_campaigns', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('event_id')->constrained('events')->cascadeOnDelete();

            $table->enum('type', ['donation', 'auction', 'fund_a_need', 'raffle', 'text_to_give']);

            $table->string('title', 255);
            $table->text('description')->nullable();
            $table->unsignedInteger('goal_cents')->nullable();
            $table->unsignedInteger('raised_cents')->default(0);

            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();

            $table->enum('status', ['draft', 'active', 'closed', 'cancelled'])->default('draft');

            $table->index('event_id');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fundraising_campaigns');
    }
};
