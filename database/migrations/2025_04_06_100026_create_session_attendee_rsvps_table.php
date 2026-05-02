<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('session_attendee_rsvps', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('session_id')->constrained('sessions')->cascadeOnDelete();
            $table->foreignUuid('attendee_id')->constrained('attendees')->cascadeOnDelete();

            $table->enum('type', ['bookmark', 'rsvp']);

            $table->enum('status', ['confirmed', 'waitlisted', 'cancelled'])->default('confirmed');

            $table->unique(['session_id', 'attendee_id']);
            $table->index('session_id');
            $table->index('attendee_id');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('session_attendee_rsvps');
    }
};
