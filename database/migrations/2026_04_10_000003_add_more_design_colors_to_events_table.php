<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->string('page_background_color', 20)->nullable()->after('primary_color');
            $table->string('event_name_color', 20)->nullable()->after('page_background_color');
            $table->string('tabs_text_color', 20)->nullable()->after('event_name_color');
            $table->string('selected_tab_text_color', 20)->nullable()->after('tabs_text_color');
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn([
                'page_background_color',
                'event_name_color',
                'tabs_text_color',
                'selected_tab_text_color',
            ]);
        });
    }
};

