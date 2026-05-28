<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('model_layouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->nullable()->constrained('brands')->cascadeOnDelete();
            $table->string('model_type', 64);
            $table->enum('context', ['form', 'table', 'infolist']);
            $table->string('role', 64)->nullable();
            $table->json('schema_json');
            $table->boolean('is_default')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['brand_id', 'model_type', 'context', 'role'], 'model_layouts_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('model_layouts');
    }
};
