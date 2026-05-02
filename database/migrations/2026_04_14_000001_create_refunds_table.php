<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('refunds', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->foreignUuid('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignUuid('event_id')->constrained('events')->cascadeOnDelete();
            $table->foreignUuid('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();

            $table->enum('type', ['full', 'partial'])->index();
            $table->unsignedInteger('amount_cents')->default(0);
            $table->string('reason', 500)->nullable();

            // For partial refunds: store refunded line ids + snapshot info.
            $table->json('meta')->nullable();

            $table->timestamps();

            $table->index('order_id');
            $table->index('event_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('refunds');
    }
};

