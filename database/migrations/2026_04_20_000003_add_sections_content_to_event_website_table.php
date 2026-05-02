<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('event_website', function (Blueprint $table) {
            if (! Schema::hasColumn('event_website', 'sections_content')) {
                $table->json('sections_content')->nullable()->after('visible_tabs');
            }
        });
    }

    public function down(): void
    {
        Schema::table('event_website', function (Blueprint $table) {
            if (Schema::hasColumn('event_website', 'sections_content')) {
                $table->dropColumn('sections_content');
            }
        });
    }
};

