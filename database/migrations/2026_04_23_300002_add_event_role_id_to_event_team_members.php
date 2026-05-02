<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('event_team_members', function (Blueprint $table): void {
            $table->foreignUuid('event_role_id')
                ->nullable()
                ->after('role')
                ->constrained('event_roles')
                ->nullOnDelete();

            $table->index('event_role_id');
        });
    }

    public function down(): void
    {
        Schema::table('event_team_members', function (Blueprint $table): void {
            $table->dropForeign(['event_role_id']);
            $table->dropColumn('event_role_id');
        });
    }
};
