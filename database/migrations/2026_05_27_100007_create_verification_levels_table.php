<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('verification_levels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained('brands')->cascadeOnDelete();
            $table->string('code', 64);
            $table->json('name');
            $table->unsignedInteger('priority')->default(0);
            $table->json('required_documents_json')->nullable();
            $table->json('required_form_codes_json')->nullable();
            $table->timestamps();

            $table->unique(['brand_id', 'code']);
            $table->index(['brand_id', 'priority']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('verification_levels');
    }
};
