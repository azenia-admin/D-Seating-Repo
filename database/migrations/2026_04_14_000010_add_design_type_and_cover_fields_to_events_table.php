<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table
                ->enum('design_type', ['cover', 'carousel'])
                ->nullable()
                ->after('slug')
                ->index();

            $table->string('cover_image', 255)->nullable()->after('design_type');
            $table->string('cover_title', 255)->nullable()->after('cover_image');
            $table->text('cover_description')->nullable()->after('cover_title');
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropIndex(['design_type']);
            $table->dropColumn(['design_type', 'cover_image', 'cover_title', 'cover_description']);
        });
    }
};

