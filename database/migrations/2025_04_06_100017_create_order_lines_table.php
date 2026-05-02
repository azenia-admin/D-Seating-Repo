<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_lines', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignUuid('ticket_type_id')->constrained('ticket_types');
            $table->foreignUuid('seat_id')->nullable()->constrained('venue_seats')->nullOnDelete();
            $table->uuid('attendee_id')->nullable();

            $table->string('ticket_name_snapshot', 255);
            $table->unsignedInteger('unit_price_cents');
            $table->unsignedInteger('fee_cents')->default(0);
            $table->unsignedInteger('discount_cents')->default(0);

            $table->enum('status', ['active', 'refunded', 'cancelled'])->default('active');

            $table->timestamp('checked_in_at')->nullable();
            $table->timestamp('refunded_at')->nullable();

            $table->index('order_id');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_lines');
    }
};
