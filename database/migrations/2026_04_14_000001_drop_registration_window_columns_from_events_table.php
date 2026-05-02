<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table): void {
            $table->dropColumn(['registration_opens_at', 'registration_closes_at']);
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table): void {
            $table->timestamp('registration_opens_at')->nullable()->after('status');
            $table->timestamp('registration_closes_at')->nullable()->after('registration_opens_at');
        });
    }
};
