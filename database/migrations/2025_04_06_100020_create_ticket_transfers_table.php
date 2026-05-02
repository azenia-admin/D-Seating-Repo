<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ticket_transfers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('order_line_id')->constrained('order_lines')->cascadeOnDelete();
            $table->foreignUuid('from_attendee_id')->constrained('attendees');
            $table->foreignUuid('to_attendee_id')->nullable()->constrained('attendees')->nullOnDelete();

            $table->string('to_email', 255);
            $table->string('transfer_token')->nullable();

            $table->enum('status', ['pending', 'accepted', 'expired', 'cancelled'])
                ->default('pending');

            $table->foreignUuid('initiated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('transferred_at')->nullable();

            $table->index('order_line_id');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_transfers');
    }
};
