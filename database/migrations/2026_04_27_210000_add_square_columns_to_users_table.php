<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->text('square_access_token')->nullable()->after('remember_token');
            $table->string('square_merchant_id', 191)->nullable()->after('square_access_token');
            $table->string('square_location_id', 191)->nullable()->after('square_merchant_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['square_access_token', 'square_merchant_id', 'square_location_id']);
        });
    }
};
