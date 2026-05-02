<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ticket_types', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('event_id')->constrained('events')->cascadeOnDelete();

            $table->string('name', 255);
            $table->text('description')->nullable();

            $table->unsignedInteger('price_cents')->default(0);

            $table->boolean('seat_enabled')->default(false);

            $table->unsignedInteger('quantity_total')->nullable();
            $table->unsignedInteger('quantity_sold')->default(0);
            $table->unsignedInteger('quantity_held')->default(0);

            $table->timestamp('sales_start_at')->nullable();
            $table->timestamp('sales_end_at')->nullable();

            $table->unsignedTinyInteger('min_per_order')->default(1);
            $table->unsignedTinyInteger('max_per_order')->nullable();

            $table->enum('visibility', ['public', 'hidden', 'invite_only'])->default('public');

            $table->decimal('fee_percent', 5, 2)->default(0);
            $table->enum('fee_type', ['absorb', 'pass_through'])->default('absorb');

            $table->boolean('requires_approval')->default(false);

            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);

            $table->index('event_id');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_types');
    }
};
