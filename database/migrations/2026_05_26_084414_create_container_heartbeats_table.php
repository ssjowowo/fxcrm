<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('container_heartbeats', function (Blueprint $table) {
            $table->id();
            $table->string('container_role', 64);
            $table->string('instance_id', 128);
            $table->timestamp('last_seen_at');
            $table->json('metadata_json')->nullable();
            $table->timestamps();

            $table->unique(['container_role', 'instance_id']);
            $table->index(['container_role', 'last_seen_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('container_heartbeats');
    }
};
