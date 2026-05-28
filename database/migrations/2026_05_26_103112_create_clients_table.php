<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained('brands')->cascadeOnDelete();
            $table->foreignId('lead_id')->nullable()->constrained('leads')->nullOnDelete();
            $table->foreignId('assigned_user_id')->nullable()->constrained('users')->nullOnDelete();

            $table->string('first_name', 80);
            $table->string('last_name', 80);
            $table->string('email', 255);
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password', 255);
            $table->string('phone', 40)->nullable();
            $table->string('locale', 8)->default('en');
            $table->boolean('two_factor_enabled')->default(false);

            // Inline address
            $table->string('address_line_1', 255)->nullable();
            $table->string('address_line_2', 255)->nullable();
            $table->string('city', 120)->nullable();
            $table->string('state_or_region', 120)->nullable();
            $table->string('state_or_region_code', 16)->nullable();
            $table->string('postal_code', 32)->nullable();
            $table->char('country_code', 2)->nullable();
            $table->string('subdivision_code', 16)->nullable();
            $table->enum('address_verification_status', [
                'unverified', 'pending_verification', 'verified_by_kyc_provider',
                'verified_by_proof_of_address_document', 'verified_by_address_lookup_api', 'disputed',
            ])->default('unverified');
            $table->timestamp('address_verified_at')->nullable();
            $table->unsignedBigInteger('address_verified_via_document_id')->nullable();
            $table->foreignId('address_verified_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('address_normalized_json')->nullable();
            $table->decimal('address_geolocation_lat', 10, 7)->nullable();
            $table->decimal('address_geolocation_lng', 10, 7)->nullable();
            $table->json('tax_residence_country_codes_json')->nullable();
            $table->boolean('is_us_tax_resident')->default(false);

            $table->timestamp('last_login_at')->nullable();
            $table->timestamp('last_trade_closed_at')->nullable();
            $table->timestamp('last_deposit_completed_at')->nullable();
            $table->timestamp('last_withdrawal_completed_at')->nullable();
            $table->timestamp('last_internal_transfer_at')->nullable();
            $table->timestamp('last_admin_activity_at')->nullable();
            $table->timestamp('last_support_interaction_at')->nullable();

            $table->boolean('has_open_trades_cached')->default(false);
            $table->unsignedInteger('consecutive_inactive_days')->default(0);

            $table->string('remember_token', 100)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['brand_id', 'email']);
            $table->index(['brand_id', 'country_code']);
            $table->index(['brand_id', 'created_at']);
            $table->index(['brand_id', 'assigned_user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clients');
    }
};
