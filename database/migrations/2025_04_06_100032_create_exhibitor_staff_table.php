<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exhibitor_staff', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('exhibitor_id')->constrained('exhibitors')->cascadeOnDelete();
            $table->foreignUuid('attendee_id')->nullable()->constrained('attendees')->nullOnDelete();

            $table->string('email', 255);
            $table->string('name', 200)->nullable();

            $table->index('exhibitor_id');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exhibitor_staff');
    }
};
