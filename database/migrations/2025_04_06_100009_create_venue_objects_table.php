<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('venue_objects', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('venue_layout_id')->constrained('venue_layouts')->cascadeOnDelete();

            $table->foreignUuid('seat_category_id')->nullable()->constrained('seat_categories')->nullOnDelete();

            $table->enum('object_type', ['row', 'table', 'shape']);

            $table->string('label', 100)->nullable();
            $table->string('section_label', 100)->nullable();
            $table->decimal('x_pos', 10, 4)->default(0);
            $table->decimal('y_pos', 10, 4)->default(0);
            $table->decimal('rotation', 6, 2)->default(0);

            $table->unsignedSmallInteger('row_seat_count')->nullable();
            $table->decimal('row_curve', 6, 2)->nullable();
            $table->decimal('row_spacing', 6, 2)->nullable();

            $table->boolean('row_label_enabled')->nullable();
            $table->string('row_label_format', 20)->nullable();
            $table->smallInteger('row_label_start')->nullable();
            $table->string('row_label_direction', 10)->nullable();
            $table->string('row_displayed_type', 20)->nullable();

            $table->boolean('seat_label_enabled')->nullable();
            $table->string('seat_label_format', 20)->nullable();
            $table->smallInteger('seat_label_start')->nullable();
            $table->string('seat_label_direction', 10)->nullable();
            $table->string('seat_displayed_type', 20)->nullable();

            $table->enum('table_shape', ['round', 'rectangle'])->nullable();
            $table->unsignedSmallInteger('table_chair_count')->nullable();
            $table->unsignedSmallInteger('table_open_spaces')->nullable();
            $table->boolean('table_auto_radius')->nullable();
            $table->decimal('table_width_ft', 6, 2)->nullable();
            $table->decimal('table_depth_ft', 6, 2)->nullable();
            $table->decimal('table_diameter_ft', 6, 2)->nullable();
            $table->boolean('table_label_visible')->nullable();
            $table->unsignedSmallInteger('chair_label_start')->nullable();
            $table->string('chair_label_direction', 20)->nullable();

            $table->enum('shape_type', ['circle', 'square', 'triangle'])->nullable();
            $table->decimal('shape_width', 8, 4)->nullable();
            $table->decimal('shape_height', 8, 4)->nullable();
            $table->string('shape_color', 7)->nullable();

            $table->index('venue_layout_id');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('venue_objects');
    }
};
