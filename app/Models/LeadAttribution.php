<?php

namespace App\Models;

use App\Concerns\BelongsToBrand;
use Database\Factories\LeadAttributionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeadAttribution extends Model
{
    /** @use HasFactory<LeadAttributionFactory> */
    use BelongsToBrand, HasFactory;

    protected $fillable = [
        'lead_id',
        'brand_id',
        'utm_source',
        'utm_medium',
        'utm_campaign',
        'utm_content',
        'utm_term',
        'referrer',
        'landing_page',
        'partner_click_id',
        'ip_hash',
        'user_agent',
        'cookie_id_hash',
        'captured_at',
    ];

    protected function casts(): array
    {
        return [
            'captured_at' => 'datetime',
        ];
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }
}
