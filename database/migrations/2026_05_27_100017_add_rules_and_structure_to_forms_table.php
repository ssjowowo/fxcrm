<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('forms', function (Blueprint $table) {
            $table->json('visibility_rules_json')->nullable()->after('submission_workflow_json');
            $table->json('mandatory_rules_json')->nullable()->after('visibility_rules_json');
            $table->json('structure_json')->nullable()->after('mandatory_rules_json');
        });
    }

    public function down(): void
    {
        Schema::table('forms', function (Blueprint $table) {
            $table->dropColumn(['visibility_rules_json', 'mandatory_rules_json', 'structure_json']);
        });
    }
};
