<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('discount_codes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('event_id')->constrained('events')->cascadeOnDelete();

            $table->string('code', 100)->index();
            $table->unique(['event_id', 'code']);

            $table->enum('discount_type', ['percent', 'fixed_cents']);
            $table->decimal('discount_value', 10, 4);

            $table->enum('scope', ['order', 'ticket_specific'])->default('order');
            $table->json('applicable_ticket_type_ids')->nullable();

            $table->unsignedInteger('max_uses')->nullable();
            $table->unsignedInteger('times_used')->default(0);

            $table->timestamp('valid_from')->nullable();
            $table->timestamp('valid_until')->nullable();
            $table->boolean('is_active')->default(true);

            $table->index('event_id');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('discount_codes');
    }
};
