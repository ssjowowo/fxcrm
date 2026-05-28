<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('screening_matches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('screening_record_id')->constrained('screening_records')->cascadeOnDelete();
            $table->string('match_type', 32)->nullable();
            $table->string('listed_entity_name');
            $table->json('listed_entity_aliases_json')->nullable();
            $table->string('listed_entity_source')->nullable();
            $table->decimal('match_confidence', 5, 2)->default(0);
            $table->json('match_details_json')->nullable();
            $table->string('status', 32)->default('open');
            $table->foreignId('reviewed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->string('action_taken_code', 32)->nullable();
            $table->timestamps();

            $table->index(['screening_record_id', 'status']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('screening_matches');
    }
};
