<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('queue_health_snapshots', function (Blueprint $table) {
            $table->id();
            $table->string('queue_name', 64);
            $table->unsignedInteger('depth')->default(0);
            $table->unsignedInteger('oldest_job_age_seconds')->default(0);
            $table->timestamp('recorded_at');
            $table->timestamps();

            $table->index(['queue_name', 'recorded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('queue_health_snapshots');
    }
};
