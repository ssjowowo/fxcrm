<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained('brands')->cascadeOnDelete();
            $table->string('code', 64);
            $table->json('name');
            $table->json('description')->nullable();
            $table->json('allowed_mime_types_json');
            $table->unsignedBigInteger('max_size_bytes')->default(10485760);
            $table->boolean('requires_expiry')->default(false);
            $table->unsignedInteger('expiry_warning_days')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['brand_id', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_types');
    }
};
