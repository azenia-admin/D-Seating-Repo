<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('refunds', function (Blueprint $table) {
            if (! Schema::hasColumn('refunds', 'stripe_refund_id')) {
                $table->string('stripe_refund_id', 80)->nullable()->after('amount_cents')->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('refunds', function (Blueprint $table) {
            if (Schema::hasColumn('refunds', 'stripe_refund_id')) {
                $table->dropColumn('stripe_refund_id');
            }
        });
    }
};
