<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('provider_health_snapshots', function (Blueprint $table) {
            $table->id();
            $table->string('provider_key', 64);
            $table->enum('status', ['healthy', 'degraded', 'down']);
            $table->unsignedInteger('latency_ms')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamp('recorded_at');
            $table->timestamps();

            $table->index(['provider_key', 'recorded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('provider_health_snapshots');
    }
};
