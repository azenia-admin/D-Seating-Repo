<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('event_website', function (Blueprint $table) {
            if (! Schema::hasColumn('event_website', 'theme_name')) {
                $table->string('theme_name', 50)->nullable()->after('theme');
            }
        });
    }

    public function down(): void
    {
        Schema::table('event_website', function (Blueprint $table) {
            if (Schema::hasColumn('event_website', 'theme_name')) {
                $table->dropColumn('theme_name');
            }
        });
    }
};

