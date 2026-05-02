<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ticket_types', function (Blueprint $table): void {
            $table->dropForeign(['event_id']);
        });

        Schema::table('ticket_types', function (Blueprint $table): void {
            $table->uuid('event_id')->nullable()->change();
        });

        Schema::table('ticket_types', function (Blueprint $table): void {
            $table->foreign('event_id')
                ->references('id')
                ->on('events')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('ticket_types', function (Blueprint $table): void {
            $table->dropForeign(['event_id']);
        });

        Schema::table('ticket_types', function (Blueprint $table): void {
            $table->uuid('event_id')->nullable(false)->change();
        });

        Schema::table('ticket_types', function (Blueprint $table): void {
            $table->foreign('event_id')
                ->references('id')
                ->on('events')
                ->cascadeOnDelete();
        });
    }
};
