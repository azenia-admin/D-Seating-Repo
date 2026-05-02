<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('text_to_give_donations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('campaign_id')
                ->constrained('text_to_give_campaigns')
                ->cascadeOnDelete();

            $table->string('donor_phone', 30);
            $table->string('donor_name', 255)->nullable();
            $table->string('donor_email', 255)->nullable();
            $table->unsignedInteger('amount_cents');
            $table->string('transaction_ref', 255)->nullable();

            $table->enum('status', ['pending', 'completed', 'failed'])->default('pending');

            $table->index('campaign_id');
            $table->timestamp('donated_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('text_to_give_donations');
    }
};
