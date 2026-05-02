<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('checkin_logs', function (Blueprint $table) {
            $table->bigIncrements('id');

            $table->foreignUuid('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignUuid('event_id')->constrained('events')->cascadeOnDelete();
            $table->foreignUuid('performed_by_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->unsignedSmallInteger('quantity_checked_in');

            $table->enum('method', ['qr_scan', 'manual_search']);

            $table->boolean('is_override')->default(false);
            $table->text('override_reason')->nullable();

            $table->string('device_info', 255)->nullable();

            $table->index('order_id');
            $table->index('event_id');
            $table->timestamp('checked_in_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('checkin_logs');
    }
};
