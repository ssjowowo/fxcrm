<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lead_attributions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->constrained('leads')->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained('brands')->cascadeOnDelete();

            $table->string('utm_source', 120)->nullable();
            $table->string('utm_medium', 120)->nullable();
            $table->string('utm_campaign', 120)->nullable();
            $table->string('utm_content', 120)->nullable();
            $table->string('utm_term', 120)->nullable();
            $table->string('referrer', 2048)->nullable();
            $table->string('landing_page', 2048)->nullable();
            $table->string('partner_click_id', 120)->nullable();
            $table->string('ip_hash', 64)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->string('cookie_id_hash', 64)->nullable();
            $table->timestamp('captured_at');

            $table->timestamps();

            $table->index(['brand_id', 'captured_at']);
            $table->index(['lead_id', 'captured_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_attributions');
    }
};
