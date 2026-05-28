<?php

namespace App\Models;

use Database\Factories\BrandFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Brand extends Model
{
    /** @use HasFactory<BrandFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'slug',
        'name',
        'default_locale',
        'enabled_locales_json',
        'settings_json',
        'theme_color',
        'is_active',
    ];

    /** Validated Material 3 seed color (falls back to the M3 baseline purple). */
    public function themeColor(): string
    {
        $value = (string) ($this->theme_color ?? '');

        return preg_match('/^#[0-9a-f]{6}$/i', $value) === 1 ? $value : '#6750A4';
    }

    protected function casts(): array
    {
        return [
            'enabled_locales_json' => 'array',
            'settings_json' => 'array',
            'is_active' => 'bool',
        ];
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'brand_user')->withTimestamps();
    }

    public function teams(): HasMany
    {
        return $this->hasMany(Team::class);
    }

    public function jurisdictions(): HasMany
    {
        return $this->hasMany(Jurisdiction::class);
    }

    public function countryJurisdictions(): HasMany
    {
        return $this->hasMany(CountryJurisdiction::class);
    }

    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }

    public function clients(): HasMany
    {
        return $this->hasMany(Client::class);
    }
}
