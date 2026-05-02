<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ensures Square manual-token columns exist on users (sandbox / dev).
 * Skips any column already present (e.g. from 2026_04_27_210000_add_square_columns_to_users_table).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'square_access_token')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->text('square_access_token')->nullable();
            });
        }
        if (! Schema::hasColumn('users', 'square_merchant_id')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->string('square_merchant_id', 191)->nullable();
            });
        }
        if (! Schema::hasColumn('users', 'square_location_id')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->string('square_location_id', 191)->nullable();
            });
        }
    }

    public function down(): void
    {
        // Non-destructive: columns may be owned by an earlier migration; do not drop here.
    }
};
