<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('donations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('campaign_id')->constrained('fundraising_campaigns')->cascadeOnDelete();
            $table->foreignUuid('attendee_id')->nullable()->constrained('attendees')->nullOnDelete();
            $table->foreignUuid('payment_id')->nullable()->constrained('payments')->nullOnDelete();

            $table->string('donor_name', 255)->nullable();
            $table->string('donor_email', 255)->nullable();

            $table->unsignedInteger('amount_cents');
            $table->boolean('is_anonymous')->default(false);
            $table->text('message')->nullable();

            $table->index('campaign_id');
            $table->timestamp('donated_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('donations');
    }
};
