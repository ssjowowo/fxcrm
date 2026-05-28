<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('brands', function (Blueprint $table) {
            // Material Design 3 seed color used to generate the tonal palette
            // (primary / secondary / tertiary). Defaults to the M3 baseline purple.
            $table->string('theme_color', 7)->default('#6750A4')->after('settings_json');
        });
    }

    public function down(): void
    {
        Schema::table('brands', function (Blueprint $table) {
            $table->dropColumn('theme_color');
        });
    }
};
