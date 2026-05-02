<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('text_to_give_campaigns', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('event_id')->unique()->constrained('events')->cascadeOnDelete();

            $table->string('keyword', 50)->unique();
            $table->string('short_code', 20)->nullable();
            $table->unsignedInteger('goal_cents')->nullable();
            $table->unsignedInteger('raised_cents')->default(0);
            $table->unsignedInteger('default_amount_cents')->nullable();

            $table->enum('status', ['active', 'paused', 'closed'])->default('active');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('text_to_give_campaigns');
    }
};
