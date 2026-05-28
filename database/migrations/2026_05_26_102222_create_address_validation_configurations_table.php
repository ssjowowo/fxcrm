<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('address_validation_configurations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained('brands')->cascadeOnDelete();
            $table->string('provider_code', 64);
            $table->string('display_name', 120);
            $table->text('credentials_encrypted_json')->nullable();
            $table->json('settings_json')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['brand_id', 'provider_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('address_validation_configurations');
    }
};
