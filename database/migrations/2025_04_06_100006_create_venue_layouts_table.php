<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('venue_layouts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('event_id')->unique()->constrained('events')->cascadeOnDelete();

            $table->decimal('canvas_width_ft', 8, 2)->default(90);
            $table->decimal('canvas_height_ft', 8, 2)->default(90);

            $table->longText('draft_json')->nullable();
            $table->longText('published_json')->nullable();

            $table->boolean('has_unpublished_changes')->default(false);

            $table->foreignUuid('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('venue_layouts');
    }
};
