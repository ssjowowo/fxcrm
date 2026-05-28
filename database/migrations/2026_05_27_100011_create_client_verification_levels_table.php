<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('client_verification_levels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained('brands')->cascadeOnDelete();
            $table->foreignId('client_id')->unique()->constrained('clients')->cascadeOnDelete();
            $table->foreignId('current_verification_level_id')->nullable()->constrained('verification_levels')->nullOnDelete();
            $table->json('levels_history_json')->nullable();
            $table->timestamp('auto_promoted_at')->nullable();
            $table->timestamp('manual_override_at')->nullable();
            $table->foreignId('manual_override_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_verification_levels');
    }
};
