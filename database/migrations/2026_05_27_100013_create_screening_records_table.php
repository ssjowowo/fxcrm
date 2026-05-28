<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('screening_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained('brands')->cascadeOnDelete();
            $table->string('subject_type', 64);
            $table->unsignedBigInteger('subject_id');
            $table->string('screening_type', 24);
            $table->string('data_source', 24)->default('kyc_bundled');
            $table->string('provider_code', 32);
            $table->string('source_reference')->nullable();
            $table->string('status', 24)->default('pending_review');
            $table->json('result_summary_json')->nullable();
            $table->json('raw_result_encrypted_json')->nullable();
            $table->unsignedInteger('match_count')->default(0);
            $table->decimal('highest_match_confidence', 5, 2)->default(0);
            $table->timestamp('screened_at')->nullable();
            $table->timestamp('next_screening_due_at')->nullable();
            $table->string('triggered_by', 24)->default('kyc_submission');
            $table->timestamps();

            $table->index(['brand_id', 'screening_type', 'status']);
            $table->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('screening_records');
    }
};
