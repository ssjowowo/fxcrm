<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BrandOnboardingSetting extends Model
{
    public const GATE_MODES = ['hard_redirect', 'soft_banner'];

    protected $fillable = [
        'brand_id',
        'portal_gate_mode',
        'abandon_after_days',
    ];

    protected function casts(): array
    {
        return [
            'abandon_after_days' => 'integer',
        ];
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public static function forBrand(int $brandId): self
    {
        return static::firstOrCreate(
            ['brand_id' => $brandId],
            ['portal_gate_mode' => 'hard_redirect', 'abandon_after_days' => 30],
        );
    }
}
