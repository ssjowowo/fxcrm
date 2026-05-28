<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->boolean('has_completed_onboarding')->default(false)->after('two_factor_enabled');
            $table->unsignedInteger('onboarding_flow_version')->nullable()->after('has_completed_onboarding');
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn(['has_completed_onboarding', 'onboarding_flow_version']);
        });
    }
};
