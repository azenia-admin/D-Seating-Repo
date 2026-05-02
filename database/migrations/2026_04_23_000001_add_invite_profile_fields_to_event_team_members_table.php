<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('event_team_members', function (Blueprint $table) {
            $table->string('invite_first_name', 120)->nullable()->after('invite_email');
            $table->string('invite_last_name', 120)->nullable()->after('invite_first_name');
            $table->string('invite_phone', 40)->nullable()->after('invite_last_name');
            $table->string('invite_title', 120)->nullable()->after('invite_phone');
            $table->text('invite_note')->nullable()->after('invite_title');
        });
    }

    public function down(): void
    {
        Schema::table('event_team_members', function (Blueprint $table) {
            $table->dropColumn([
                'invite_first_name',
                'invite_last_name',
                'invite_phone',
                'invite_title',
                'invite_note',
            ]);
        });
    }
};

