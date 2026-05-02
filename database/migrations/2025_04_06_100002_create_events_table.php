<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('organizer_id')->constrained('users')->cascadeOnDelete();

            $table->enum('event_format', ['in_person', 'virtual', 'hybrid'])->nullable();

            $table->json('modules')->nullable();
            $table->json('fundraising_tools')->nullable();

            $table->string('name', 255);
            $table->string('slug', 50)->unique();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->string('timezone', 64)->default('UTC');

            $table->enum('location_type', ['venue', 'online', 'tbd', 'other'])->default('venue');
            $table->string('location_name', 255)->nullable();
            $table->text('location_address')->nullable();
            $table->decimal('location_lat', 10, 7)->nullable();
            $table->decimal('location_lng', 10, 7)->nullable();
            $table->string('location_place_id', 255)->nullable();
            $table->text('location_formatted_address')->nullable();

            $table->enum('status', [
                'draft',
                'published',
                'ended',
                'cancelled',
            ])->default('draft')->index();

            $table->timestamp('registration_opens_at')->nullable();
            $table->timestamp('registration_closes_at')->nullable();
            $table->timestamp('pre_event_access_at')->nullable();

            $table->string('event_type', 100)->nullable();
            $table->boolean('is_private')->default(false);
            $table->unsignedInteger('capacity')->nullable();

            $table->unsignedTinyInteger('wizard_step')->default(1);
            $table->boolean('wizard_completed')->default(false);

            $table->timestamp('published_at')->nullable();

            $table->timestamps();

            $table->index('organizer_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
