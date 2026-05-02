<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->string('carousel_image', 255)->nullable()->after('banner_image');
            $table->string('carousel_title', 255)->nullable()->after('carousel_image');
            $table->text('carousel_description')->nullable()->after('carousel_title');
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn(['carousel_image', 'carousel_title', 'carousel_description']);
        });
    }
};

