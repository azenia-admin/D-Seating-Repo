<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('venue_layouts', function (Blueprint $table): void {
            $table->boolean('is_locked')->default(false)->after('has_unpublished_changes');
        });

        DB::table('venue_layouts')
            ->whereNotNull('published_json')
            ->whereRaw('TRIM(published_json) != ?', [''])
            ->update(['is_locked' => true]);
    }

    public function down(): void
    {
        Schema::table('venue_layouts', function (Blueprint $table): void {
            $table->dropColumn('is_locked');
        });
    }
};
