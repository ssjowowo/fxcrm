<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained('brands')->cascadeOnDelete();
            $table->string('subject_type', 64);
            $table->unsignedBigInteger('subject_id');
            $table->foreignId('agent_user_id')->constrained('users')->restrictOnDelete();
            $table->enum('direction', ['inbound', 'outbound']);
            $table->timestamp('started_at');
            $table->timestamp('ended_at')->nullable();
            $table->enum('outcome', [
                'connected', 'voicemail', 'no_answer', 'wrong_number', 'do_not_call_request', 'other',
            ]);
            $table->longText('summary')->nullable();
            $table->uuid('recording_media_uuid')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['brand_id', 'subject_type', 'subject_id', 'started_at']);
            $table->index(['brand_id', 'agent_user_id', 'started_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calls');
    }
};
