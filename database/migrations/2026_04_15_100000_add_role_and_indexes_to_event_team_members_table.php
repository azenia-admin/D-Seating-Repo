<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('event_team_members', function (Blueprint $table): void {
            $table->string('role', 32)->default('staff')->after('user_id');
            $table->foreignUuid('invited_by')->nullable()->after('role')->constrained('users')->nullOnDelete();
            $table->timestamp('updated_at')->nullable();
        });

        Schema::table('event_team_members', function (Blueprint $table): void {
            $table->index(['user_id', 'revoked_at', 'accepted_at'], 'event_team_members_user_revoked_accepted_idx');
            $table->index(['event_id', 'revoked_at'], 'event_team_members_event_revoked_idx');
        });
    }

    public function down(): void
    {
        Schema::table('event_team_members', function (Blueprint $table): void {
            $table->dropIndex('event_team_members_user_revoked_accepted_idx');
            $table->dropIndex('event_team_members_event_revoked_idx');
            $table->dropForeign(['invited_by']);
            $table->dropColumn(['role', 'invited_by', 'updated_at']);
        });
    }
};
