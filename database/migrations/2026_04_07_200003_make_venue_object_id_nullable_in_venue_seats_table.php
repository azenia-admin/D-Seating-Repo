<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('venue_seats', function (Blueprint $table) {
            $table->foreignUuid('venue_object_id')
                ->nullable()
                ->default(null)
                ->change();
        });
    }

    public function down(): void
    {
        Schema::table('venue_seats', function (Blueprint $table) {
            $table->foreignUuid('venue_object_id')
                ->nullable(false)
                ->change();
        });
    }
};
