<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registration_form_responses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('attendee_id')->constrained('attendees')->cascadeOnDelete();
            $table->foreignUuid('field_id')
                ->constrained('registration_form_fields')
                ->cascadeOnDelete();

            $table->text('value')->nullable();

            $table->index('attendee_id');
            $table->index('field_id');
            $table->unique(['attendee_id', 'field_id']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registration_form_responses');
    }
};
