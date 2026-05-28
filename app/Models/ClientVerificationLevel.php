<?php

namespace App\Models;

use App\Concerns\BelongsToBrand;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientVerificationLevel extends Model
{
    use BelongsToBrand;

    protected $fillable = [
        'brand_id',
        'client_id',
        'current_verification_level_id',
        'levels_history_json',
        'auto_promoted_at',
        'manual_override_at',
        'manual_override_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'levels_history_json' => 'array',
            'auto_promoted_at' => 'datetime',
            'manual_override_at' => 'datetime',
        ];
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function currentLevel(): BelongsTo
    {
        return $this->belongsTo(VerificationLevel::class, 'current_verification_level_id');
    }
}
