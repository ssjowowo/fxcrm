<?php

namespace App\Models;

use App\Concerns\BelongsToBrand;
use Database\Factories\CountryJurisdictionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CountryJurisdiction extends Model
{
    /** @use HasFactory<CountryJurisdictionFactory> */
    use BelongsToBrand, HasFactory;

    protected $fillable = [
        'brand_id',
        'country_code',
        'jurisdiction_id',
        'is_blocked_for_registration',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'is_blocked_for_registration' => 'bool',
        ];
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function jurisdiction(): BelongsTo
    {
        return $this->belongsTo(Jurisdiction::class);
    }
}
