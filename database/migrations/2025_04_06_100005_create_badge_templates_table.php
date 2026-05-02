<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('badge_templates', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('event_id')->unique()->constrained('events')->cascadeOnDelete();

            $table->string('name', 100)->default('Standard Badge');
            $table->decimal('width_mm', 6, 2)->default(100);
            $table->decimal('height_mm', 6, 2)->default(70);

            $table->longText('layout_json')->nullable();

            $table->json('fields_to_print')->nullable();

            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('badge_templates');
    }
};
