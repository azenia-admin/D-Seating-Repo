<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('event_settings', function (Blueprint $table) {
            // Stripe Connect (Standard OAuth)
            $table->string('stripe_connect_account_id')->nullable()->after('offline_payment_methods');
            $table->string('stripe_connect_status')->nullable()->after('stripe_connect_account_id'); // active | restricted | pending

            // Square OAuth
            $table->string('square_merchant_id')->nullable()->after('stripe_connect_status');
            $table->string('square_location_id')->nullable()->after('square_merchant_id');
            $table->text('square_access_token')->nullable()->after('square_location_id');
            $table->text('square_refresh_token')->nullable()->after('square_access_token');
            $table->timestamp('square_token_expires_at')->nullable()->after('square_refresh_token');

            // Which provider is active for checkout
            $table->string('active_payment_provider')->nullable()->after('square_token_expires_at'); // stripe | square
        });
    }

    public function down(): void
    {
        Schema::table('event_settings', function (Blueprint $table) {
            $table->dropColumn([
                'stripe_connect_account_id',
                'stripe_connect_status',
                'square_merchant_id',
                'square_location_id',
                'square_access_token',
                'square_refresh_token',
                'square_token_expires_at',
                'active_payment_provider',
            ]);
        });
    }
};
