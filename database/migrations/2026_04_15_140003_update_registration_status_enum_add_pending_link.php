<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement("ALTER TABLE attendees MODIFY COLUMN registration_status ENUM(
            'pending_approval',
            'registered',
            'pending_link',
            'checked_in',
            'cancelled',
            'refunded'
        ) NOT NULL DEFAULT 'registered'");
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement("UPDATE attendees SET registration_status = 'registered' WHERE registration_status = 'pending_link'");

        DB::statement("ALTER TABLE attendees MODIFY COLUMN registration_status ENUM(
            'pending_approval',
            'registered',
            'checked_in',
            'cancelled',
            'refunded'
        ) NOT NULL DEFAULT 'registered'");
    }
};
