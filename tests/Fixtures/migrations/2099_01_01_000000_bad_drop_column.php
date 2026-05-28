<?php

// Fixture: intentionally lacks @migration-safety annotation. The
// MigrationSafetyTest scans this file to verify the linter rejects unsafe
// operations. Do NOT add a real `up()` body — this file is only a static
// fixture for the linter, never executed against the DB.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('legacy_field');
        });
    }
};
