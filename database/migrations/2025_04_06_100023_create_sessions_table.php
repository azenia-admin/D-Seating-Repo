<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sessions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('event_id')->constrained('events')->cascadeOnDelete();
            $table->foreignUuid('track_id')->nullable()->constrained('session_tracks')->nullOnDelete();
            $table->uuid('sponsor_id')->nullable();

            $table->string('title', 255);
            $table->text('description')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->string('room', 150)->nullable();
            $table->unsignedInteger('capacity')->nullable();

            $table->enum('session_type', [
                'keynote',
                'main_stage',
                'workshop',
                'panel',
                'networking',
                'break',
                'other',
                'regular',
            ])->default('regular')->nullable();

            $table->enum('status', ['draft', 'published', 'cancelled'])->default('draft');
            $table->boolean('is_bookmarkable')->default(true);
            $table->boolean('requires_rsvp')->default(false);

            $table->string('thumbnail_path')->nullable();
            $table->json('attachments')->nullable();

            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->index('event_id');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
    }
};
