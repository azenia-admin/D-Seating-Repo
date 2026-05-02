<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_website', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('event_id')->unique()->constrained('events')->cascadeOnDelete();

            $table->string('theme', 50)->default('classic');
            $table->string('logo_path')->nullable();
            $table->string('hero_image_path')->nullable();
            $table->string('card_image_path')->nullable();
            $table->string('primary_color', 7)->nullable();

            $table->longText('about_content')->nullable();

            $table->json('visible_tabs')->nullable();

            $table->string('contact_name', 255)->nullable();
            $table->string('contact_email', 255)->nullable();
            $table->string('contact_phone', 30)->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_website');
    }
};
