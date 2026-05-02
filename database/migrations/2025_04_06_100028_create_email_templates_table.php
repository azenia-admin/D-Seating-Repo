<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_templates', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('event_id')->nullable()->constrained('events')->cascadeOnDelete();

            $table->enum('type', [
                'order_confirmation',
                'payment_reminder',
                'payment_received',
                'checkin_confirmation',
                'speaker_invite',
                'transfer_notification',
            ]);

            $table->string('subject', 255);
            $table->longText('body_html');

            $table->boolean('is_active')->default(true);

            $table->unique(['event_id', 'type']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_templates');
    }
};
