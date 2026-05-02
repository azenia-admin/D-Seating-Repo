<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('order_id')->constrained('orders')->cascadeOnDelete();

            $table->foreignUuid('recorded_by_user_id')->nullable()->constrained('users')->nullOnDelete();

            $table->enum('method', ['stripe', 'cash', 'check']);
            $table->unsignedInteger('amount_cents');

            $table->enum('status', [
                'pending',
                'completed',
                'failed',
                'refunded',
                'partially_refunded',
            ])->default('pending');

            $table->string('stripe_payment_intent_id')->nullable()->index();
            $table->string('stripe_charge_id')->nullable();
            $table->string('stripe_status')->nullable();

            $table->unsignedInteger('refunded_amount_cents')->default(0);

            $table->string('reference_note', 255)->nullable();

            $table->timestamp('paid_at')->nullable();
            $table->index('order_id');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
