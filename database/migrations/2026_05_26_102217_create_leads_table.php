<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained('brands')->cascadeOnDelete();

            $table->string('first_name', 80)->nullable();
            $table->string('last_name', 80)->nullable();
            $table->string('email', 255)->nullable();
            $table->string('phone', 40)->nullable();
            $table->foreignId('assigned_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 32)->default('new');

            // Inline address (per spec §6)
            $table->string('address_line_1', 255)->nullable();
            $table->string('address_line_2', 255)->nullable();
            $table->string('city', 120)->nullable();
            $table->string('state_or_region', 120)->nullable();
            $table->string('state_or_region_code', 16)->nullable();
            $table->string('postal_code', 32)->nullable();
            $table->char('country_code', 2)->nullable();
            $table->string('subdivision_code', 16)->nullable();

            $table->enum('address_verification_status', [
                'unverified',
                'pending_verification',
                'verified_by_kyc_provider',
                'verified_by_proof_of_address_document',
                'verified_by_address_lookup_api',
                'disputed',
            ])->default('unverified');
            $table->timestamp('address_verified_at')->nullable();
            $table->unsignedBigInteger('address_verified_via_document_id')->nullable();
            $table->foreignId('address_verified_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('address_normalized_json')->nullable();
            $table->decimal('address_geolocation_lat', 10, 7)->nullable();
            $table->decimal('address_geolocation_lng', 10, 7)->nullable();
            $table->json('tax_residence_country_codes_json')->nullable();
            $table->boolean('is_us_tax_resident')->default(false);

            $table->timestamps();
            $table->softDeletes();

            $table->index(['brand_id', 'created_at']);
            $table->index(['brand_id', 'email']);
            $table->index(['brand_id', 'country_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};
