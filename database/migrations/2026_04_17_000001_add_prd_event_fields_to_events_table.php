<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            if (! Schema::hasColumn('events', 'event_logo')) {
                $table->string('event_logo')->nullable()->after('thumbnail_image');
            }
            if (! Schema::hasColumn('events', 'organizer_name')) {
                $table->string('organizer_name', 191)->nullable()->after('organizer_id');
            }
            if (! Schema::hasColumn('events', 'organizer_support_email')) {
                $table->string('organizer_support_email', 191)->nullable()->after('organizer_name');
            }
            if (! Schema::hasColumn('events', 'allow_post_event_access')) {
                $table->boolean('allow_post_event_access')->default(false)->after('pre_event_access_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            if (Schema::hasColumn('events', 'allow_post_event_access')) {
                $table->dropColumn('allow_post_event_access');
            }
            if (Schema::hasColumn('events', 'organizer_support_email')) {
                $table->dropColumn('organizer_support_email');
            }
            if (Schema::hasColumn('events', 'organizer_name')) {
                $table->dropColumn('organizer_name');
            }
            if (Schema::hasColumn('events', 'event_logo')) {
                $table->dropColumn('event_logo');
            }
        });
    }
};

