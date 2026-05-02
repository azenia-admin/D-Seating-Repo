<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('event_galleries', function (Blueprint $table) {
            $table->string('title', 255)->nullable()->after('image');
            $table->string('description', 500)->nullable()->after('title');
        });
    }

    public function down(): void
    {
        Schema::table('event_galleries', function (Blueprint $table) {
            $table->dropColumn(['title', 'description']);
        });
    }
};

