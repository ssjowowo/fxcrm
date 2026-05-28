<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('custom_fields', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->nullable()->constrained('brands')->cascadeOnDelete();
            $table->string('model_type', 64);
            $table->string('code', 64);
            $table->json('label_translatable_json');
            $table->json('description_translatable_json')->nullable();
            $table->enum('type', [
                'text', 'textarea', 'number', 'email', 'phone', 'url',
                'select', 'multiselect', 'boolean', 'date', 'datetime', 'file',
            ]);
            $table->json('config_json')->nullable();
            $table->json('validation_rules_json')->nullable();
            $table->string('default_value', 500)->nullable();
            $table->boolean('is_required')->default(false);
            $table->boolean('is_visible_in_table')->default(false);
            $table->unsignedInteger('position')->default(0);
            $table->string('section', 64)->default('custom_fields');
            $table->unsignedTinyInteger('column_span')->default(2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['brand_id', 'model_type', 'code']);
            $table->index(['brand_id', 'model_type', 'is_active', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('custom_fields');
    }
};
