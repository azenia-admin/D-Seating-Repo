<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Add the new JSON column (nullable so existing rows don't break)
        Schema::table('access_codes', function (Blueprint $table) {
            $table->json('unlocks_ticket_type_ids')->nullable()->after('event_id');
        });

        // 2. Migrate existing rows: wrap the single ID into a JSON array
        DB::table('access_codes')->orderBy('id')->chunk(200, function ($rows) {
            foreach ($rows as $row) {
                DB::table('access_codes')
                    ->where('id', $row->id)
                    ->update(['unlocks_ticket_type_ids' => json_encode([$row->unlocks_ticket_type_id])]);
            }
        });

        // 3. Make the new column non-nullable now that all rows are filled
        Schema::table('access_codes', function (Blueprint $table) {
            $table->json('unlocks_ticket_type_ids')->nullable(false)->change();
        });

        // 4. Drop the old FK constraint and column
        Schema::table('access_codes', function (Blueprint $table) {
            $table->dropForeign(['unlocks_ticket_type_id']);
            $table->dropColumn('unlocks_ticket_type_id');
        });
    }

    public function down(): void
    {
        Schema::table('access_codes', function (Blueprint $table) {
            $table->foreignUuid('unlocks_ticket_type_id')
                ->nullable()
                ->after('event_id')
                ->constrained('ticket_types')
                ->cascadeOnDelete();
        });

        DB::table('access_codes')->orderBy('id')->chunk(200, function ($rows) {
            foreach ($rows as $row) {
                $ids = json_decode((string) $row->unlocks_ticket_type_ids, true);
                $first = is_array($ids) && isset($ids[0]) ? $ids[0] : null;
                DB::table('access_codes')
                    ->where('id', $row->id)
                    ->update(['unlocks_ticket_type_id' => $first]);
            }
        });

        Schema::table('access_codes', function (Blueprint $table) {
            $table->dropColumn('unlocks_ticket_type_ids');
        });
    }
};
