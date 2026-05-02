<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('event_id')->constrained('events')->cascadeOnDelete();
            $table->foreignUuid('buyer_id')->nullable()->constrained('buyers')->nullOnDelete();
            $table->foreignUuid('discount_code_id')->nullable()->constrained('discount_codes')->nullOnDelete();
            $table->foreignUuid('access_code_id')->nullable()->constrained('access_codes')->nullOnDelete();

            $table->foreignUuid('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();

            $table->string('order_number', 20)->unique();

            $table->enum('order_type', ['online', 'manual'])->default('online');

            $table->enum('status', [
                'draft',
                'pending_payment',
                'paid',
                'free',
                'expired',
                'cancelled',
                'refunded',
                'partially_refunded',
            ])->default('draft')->index();

            $table->enum('payment_method', ['stripe', 'cash', 'check'])->nullable();

            $table->boolean('send_to_guests')->default(false);

            $table->unsignedInteger('subtotal_cents')->default(0);
            $table->unsignedInteger('discount_cents')->default(0);
            $table->unsignedInteger('fee_cents')->default(0);
            $table->unsignedInteger('total_cents')->default(0);
            $table->unsignedInteger('amount_paid_cents')->default(0);

            $table->string('qr_code', 36)->unique();

            $table->unsignedSmallInteger('checkin_count')->default(0);

            $table->timestamp('expires_at')->nullable()->index();

            $table->text('internal_notes')->nullable();
            $table->timestamp('cancelled_at')->nullable();

            $table->index('event_id');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
