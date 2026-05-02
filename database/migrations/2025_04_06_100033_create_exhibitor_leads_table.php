<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exhibitor_leads', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('exhibitor_id')->constrained('exhibitors')->cascadeOnDelete();
            $table->foreignUuid('attendee_id')->nullable()->constrained('attendees')->nullOnDelete();
            $table->foreignUuid('captured_by_staff_id')
                ->nullable()
                ->constrained('exhibitor_staff')
                ->nullOnDelete();

            $table->string('name', 200)->nullable();
            $table->string('email', 255)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('company', 255)->nullable();
            $table->text('notes')->nullable();

            $table->enum('qualification', ['hot', 'warm', 'cold'])->nullable();

            $table->index('exhibitor_id');
            $table->timestamp('captured_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exhibitor_leads');
    }
};
