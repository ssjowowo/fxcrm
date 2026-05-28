<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kyc_configurations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained('brands')->cascadeOnDelete();
            $table->string('provider_code', 32);
            $table->string('mode', 16)->default('sandbox');
            $table->string('display_name')->nullable();
            $table->json('credentials_encrypted_json')->nullable();
            $table->json('settings_json')->nullable();
            $table->json('eligibility_rules_json')->nullable();
            $table->boolean('auto_pull_documents')->default(true);
            $table->boolean('auto_apply_verdicts')->default(false);
            $table->string('kyc_address_mismatch_policy', 40)->default('flag_for_admin_review');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['brand_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kyc_configurations');
    }
};
