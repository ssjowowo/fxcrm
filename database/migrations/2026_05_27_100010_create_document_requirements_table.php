<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_requirements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained('brands')->cascadeOnDelete();
            $table->string('subject_type', 64);
            $table->foreignId('document_type_id')->constrained('document_types')->cascadeOnDelete();
            $table->string('purpose', 32);
            $table->json('rules_json')->nullable();
            $table->timestamps();

            $table->index(['brand_id', 'subject_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_requirements');
    }
};
