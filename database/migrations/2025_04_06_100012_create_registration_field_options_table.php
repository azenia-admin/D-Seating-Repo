<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registration_field_options', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('field_id')
                ->constrained('registration_form_fields')
                ->cascadeOnDelete();

            $table->string('label', 255);
            $table->string('value', 255);
            $table->unsignedSmallInteger('sort_order')->default(0);

            $table->index('field_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registration_field_options');
    }
};
