<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('event_settings', function (Blueprint $table): void {
            $table->boolean('allow_offline_payments')->default(false)->after('allow_unpaid_checkin');
            $table->json('offline_payment_methods')->nullable()->after('allow_offline_payments');
        });
    }

    public function down(): void
    {
        Schema::table('event_settings', function (Blueprint $table): void {
            $table->dropColumn(['allow_offline_payments', 'offline_payment_methods']);
        });
    }
};

