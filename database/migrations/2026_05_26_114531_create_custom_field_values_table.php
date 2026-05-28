<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('custom_field_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('custom_field_id')->constrained('custom_fields')->cascadeOnDelete();
            $table->string('customizable_type', 64);
            $table->unsignedBigInteger('customizable_id');
            $table->text('value_text')->nullable();
            $table->decimal('value_number', 20, 8)->nullable();
            $table->timestamp('value_date')->nullable();
            $table->boolean('value_boolean')->nullable();
            $table->json('value_json')->nullable();
            $table->timestamps();

            $table->unique(['custom_field_id', 'customizable_type', 'customizable_id'], 'cfv_field_subject_unique');
            $table->index(['customizable_type', 'customizable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('custom_field_values');
    }
};
