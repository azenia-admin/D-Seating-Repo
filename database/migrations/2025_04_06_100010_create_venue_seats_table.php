<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('venue_seats', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('venue_layout_id')->constrained('venue_layouts')->cascadeOnDelete();
            $table->foreignUuid('venue_object_id')->constrained('venue_objects')->cascadeOnDelete();

            $table->foreignUuid('seat_category_id')->nullable()->constrained('seat_categories')->nullOnDelete();

            $table->string('seat_ref', 50)->index();
            $table->string('seat_number', 20)->nullable();

            $table->decimal('x_pos', 10, 4);
            $table->decimal('y_pos', 10, 4);

            $table->enum('status', ['available', 'held_online', 'held_offline', 'sold', 'blocked'])
                ->default('available')
                ->index();

            $table->timestamp('held_until')->nullable();

            $table->boolean('is_open_space')->default(false);

            $table->index('venue_layout_id');
            $table->index('venue_object_id');
            $table->unique(['venue_layout_id', 'seat_ref']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('venue_seats');
    }
};
