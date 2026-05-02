<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendees', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('order_id')->constrained('orders')->cascadeOnDelete();

            $table->foreignUuid('event_id')->constrained('events')->cascadeOnDelete();

            $table->string('first_name', 100);
            $table->string('last_name', 100);

            $table->string('email', 191)->nullable()->index();
            $table->string('phone', 30)->nullable()->index();

            $table->string('address_line1', 255)->nullable();
            $table->string('address_city', 100)->nullable();
            $table->string('address_country', 2)->nullable();

            $table->enum('registration_status', [
                'pending_approval',
                'registered',
                'checked_in',
                'cancelled',
                'refunded',
            ])->default('registered');

            $table->timestamp('approved_at')->nullable();
            $table->timestamp('denied_at')->nullable();

            $table->json('form_responses')->nullable();

            $table->timestamp('confirmation_sent_at')->nullable();

            $table->index('event_id');
            $table->index('order_id');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendees');
    }
};
