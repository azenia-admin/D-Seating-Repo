<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seat_categories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('event_id')->constrained('events')->cascadeOnDelete();

            $table->uuid('ticket_type_id')->nullable();

            $table->string('name', 150);
            $table->string('color_hex', 7)->default('#3B82F6');
            $table->string('description', 255)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);

            $table->index('event_id');
            $table->unique(['event_id', 'name']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seat_categories');
    }
};
