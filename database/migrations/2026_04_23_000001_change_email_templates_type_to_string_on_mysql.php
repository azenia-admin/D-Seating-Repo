<?php

/**
 * MySQL stores email_templates.type as ENUM from the original schema.
 * Values such as attendee_ticket are rejected with "Data truncated" unless the ENUM
 * list was expanded on every environment. Using VARCHAR avoids silent truncation and
 * matches the post-migration SQLite definition.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'mysql') {
            return;
        }

        DB::statement('ALTER TABLE `email_templates` MODIFY `type` VARCHAR(64) NOT NULL');
    }

    public function down(): void
    {
        // Intentionally left blank: reverting to ENUM risks dropping rows with newer types.
    }
};
