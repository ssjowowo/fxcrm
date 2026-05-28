<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('country_jurisdictions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained('brands')->cascadeOnDelete();
            $table->char('country_code', 2);
            $table->foreignId('jurisdiction_id')->nullable()->constrained('jurisdictions')->nullOnDelete();
            $table->boolean('is_blocked_for_registration')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['brand_id', 'country_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('country_jurisdictions');
    }
};
