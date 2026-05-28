<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sensitive_operations', function (Blueprint $table) {
            $table->string('code', 64)->primary();
            $table->json('display_name');
            $table->string('description')->nullable();
            $table->boolean('is_step_up_required')->default(true);
            $table->json('allowed_factors_json')->nullable();
            $table->unsignedInteger('step_up_token_ttl_seconds')->default(300);
            $table->unsignedInteger('step_up_remember_minutes')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sensitive_operations');
    }
};
