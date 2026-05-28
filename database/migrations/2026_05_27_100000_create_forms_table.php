<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('forms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained('brands')->cascadeOnDelete();
            $table->string('code', 64);
            $table->json('name');
            $table->json('description')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->string('status', 16)->default('draft');
            $table->json('field_definitions_json');
            $table->json('submission_workflow_json')->nullable();
            $table->boolean('is_compliance_tagged')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['brand_id', 'code']);
            $table->index(['brand_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('forms');
    }
};
