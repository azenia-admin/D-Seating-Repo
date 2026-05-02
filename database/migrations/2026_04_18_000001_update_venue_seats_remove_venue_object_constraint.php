<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The new CSS-transform seat planner (v2) stores items as a flat FurnitureItem array
 * rather than Konva objects. venue_seats no longer references venue_objects.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Make venue_object_id fully nullable and drop the foreign key
        // so it can be null for seats created by the new v2 planner.
        Schema::table('venue_seats', function (Blueprint $table): void {
            // Drop old FK + index if they still exist.
            try {
                $table->dropForeign(['venue_object_id']);
            } catch (Throwable) {
            }

            try {
                $table->dropIndex('venue_seats_venue_object_id_index');
            } catch (Throwable) {
            }
        });

        Schema::table('venue_seats', function (Blueprint $table): void {
            $table->foreignUuid('venue_object_id')
                ->nullable()
                ->change();
        });
    }

    public function down(): void
    {
        // Reverting is intentionally a no-op: re-adding the FK would fail
        // for rows whose venue_object_id is now NULL.
    }
};
