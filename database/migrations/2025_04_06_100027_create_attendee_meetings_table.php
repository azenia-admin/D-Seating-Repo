<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendee_meetings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('event_id')->constrained('events')->cascadeOnDelete();
            $table->foreignUuid('requester_attendee_id')->constrained('attendees')->cascadeOnDelete();
            $table->foreignUuid('recipient_attendee_id')->constrained('attendees')->cascadeOnDelete();

            $table->timestamp('proposed_at');
            $table->unsignedSmallInteger('duration_minutes')->default(30);
            $table->string('location_note', 255)->nullable();
            $table->text('message')->nullable();

            $table->enum('status', ['pending', 'accepted', 'declined', 'cancelled', 'completed'])
                ->default('pending');

            $table->index('event_id');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendee_meetings');
    }
};
