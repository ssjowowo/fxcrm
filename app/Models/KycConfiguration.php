<?php

namespace App\Models;

use App\Concerns\BelongsToBrand;
use Database\Factories\KycConfigurationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class KycConfiguration extends Model
{
    /** @use HasFactory<KycConfigurationFactory> */
    use BelongsToBrand, HasFactory, SoftDeletes;

    public const ADDRESS_MISMATCH_POLICIES = ['flag_for_admin_review', 'auto_overwrite_with_kyc_address'];

    protected $fillable = [
        'brand_id',
        'provider_code',
        'mode',
        'display_name',
        'credentials_encrypted_json',
        'settings_json',
        'eligibility_rules_json',
        'auto_pull_documents',
        'auto_apply_verdicts',
        'kyc_address_mismatch_policy',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'credentials_encrypted_json' => 'encrypted:array',
            'settings_json' => 'array',
            'eligibility_rules_json' => 'array',
            'auto_pull_documents' => 'bool',
            'auto_apply_verdicts' => 'bool',
            'is_active' => 'bool',
        ];
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }
}
