<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('screening_configurations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained('brands')->cascadeOnDelete();
            $table->string('screening_type', 24);
            $table->string('data_source', 24)->default('kyc_bundled');
            $table->string('kyc_provider_code', 32)->nullable();
            $table->timestamps();

            $table->unique(['brand_id', 'screening_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('screening_configurations');
    }
};
