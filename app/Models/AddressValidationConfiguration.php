<?php

namespace App\Models;

use App\Concerns\BelongsToBrand;
use Database\Factories\AddressValidationConfigurationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class AddressValidationConfiguration extends Model
{
    /** @use HasFactory<AddressValidationConfigurationFactory> */
    use BelongsToBrand, HasFactory, SoftDeletes;

    protected $fillable = [
        'brand_id',
        'provider_code',
        'display_name',
        'credentials_encrypted_json',
        'settings_json',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'credentials_encrypted_json' => 'encrypted:array',
            'settings_json' => 'array',
            'is_active' => 'bool',
        ];
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }
}
