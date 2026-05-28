<?php

namespace Database\Seeders;

use App\Models\SensitiveOperation;
use Illuminate\Database\Seeder;

class SensitiveOperationsSeeder extends Seeder
{
    public const OPERATIONS = [
        ['code' => 'kyc_provider_credentials_change', 'name' => 'Change KYC provider credentials'],
        ['code' => 'screening_match_clear_high_confidence', 'name' => 'Clear high-confidence screening match'],
        ['code' => 'document.force_delete', 'name' => 'Permanently delete a document file'],
    ];

    public function run(): void
    {
        foreach (self::OPERATIONS as $op) {
            SensitiveOperation::updateOrCreate(
                ['code' => $op['code']],
                [
                    'display_name' => ['en' => $op['name']],
                    'is_step_up_required' => true,
                    'allowed_factors_json' => ['totp'],
                    'step_up_token_ttl_seconds' => 300,
                    'step_up_remember_minutes' => 0,
                ],
            );
        }
    }
}
