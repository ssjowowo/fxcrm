<?php

namespace App\Models;

use App\Concerns\BelongsToBrand;
use Database\Factories\JurisdictionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Jurisdiction extends Model
{
    /** @use HasFactory<JurisdictionFactory> */
    use BelongsToBrand, HasFactory, SoftDeletes;

    protected $fillable = [
        'brand_id',
        'code',
        'display_name',
        'description',
        'metadata_json',
    ];

    protected function casts(): array
    {
        return [
            'metadata_json' => 'array',
        ];
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function countryJurisdictions(): HasMany
    {
        return $this->hasMany(CountryJurisdiction::class);
    }
}
