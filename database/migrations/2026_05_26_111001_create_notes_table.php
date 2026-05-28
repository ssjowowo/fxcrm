<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained('brands')->cascadeOnDelete();
            $table->string('subject_type', 64);
            $table->unsignedBigInteger('subject_id');
            $table->foreignId('created_by_user_id')->constrained('users')->restrictOnDelete();
            $table->longText('body');
            $table->timestamp('pinned_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['brand_id', 'subject_type', 'subject_id', 'created_at']);
            $table->index(['brand_id', 'pinned_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notes');
    }
};
