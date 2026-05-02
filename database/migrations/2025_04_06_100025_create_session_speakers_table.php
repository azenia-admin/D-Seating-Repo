<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('session_speakers', function (Blueprint $table) {
            $table->foreignUuid('session_id')->constrained('sessions')->cascadeOnDelete();
            $table->foreignUuid('speaker_id')->constrained('speakers')->cascadeOnDelete();
            $table->string('role', 50)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);

            $table->primary(['session_id', 'speaker_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('session_speakers');
    }
};
