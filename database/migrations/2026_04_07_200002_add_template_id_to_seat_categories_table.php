<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('seat_categories', function (Blueprint $table) {
            $table->foreignUuid('template_id')
                ->nullable()
                ->after('event_id')
                ->constrained('seat_category_templates')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('seat_categories', function (Blueprint $table) {
            $table->dropForeign(['template_id']);
            $table->dropColumn('template_id');
        });
    }
};
