<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->foreignUuid('template_id')
                ->nullable()
                ->constrained('email_templates')
                ->nullOnDelete();

            $table->enum('recipient_type', ['buyer', 'attendee', 'speaker', 'exhibitor']);
            $table->uuid('recipient_id');
            $table->string('recipient_email', 255);

            $table->enum('notification_type', [
                'order_confirmation',
                'payment_reminder',
                'payment_received',
                'checkin_confirmation',
                'speaker_invite',
                'transfer_notification',
            ]);

            $table->timestamp('sent_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->string('provider_message_id', 255)->nullable();

            $table->index('order_id');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_logs');
    }
};
