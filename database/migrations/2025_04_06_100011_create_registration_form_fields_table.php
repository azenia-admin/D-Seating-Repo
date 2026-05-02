<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registration_form_fields', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('event_id')->constrained('events')->cascadeOnDelete();

            $table->enum('applies_to', ['buyer', 'attendee', 'both'])->default('attendee');

            $table->json('ticket_type_ids')->nullable();

            $table->enum('field_type', [
                'text', 'textarea', 'email', 'phone', 'number',
                'select', 'multiselect', 'checkbox', 'date', 'file_upload',
            ]);

            $table->string('label', 255);
            $table->string('placeholder', 255)->nullable();
            $table->boolean('is_required')->default(false);

            $table->boolean('is_system_field')->default(false);

            $table->json('conditional_logic')->nullable();

            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->index('event_id');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registration_form_fields');
    }
};
