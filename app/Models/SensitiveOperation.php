<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SensitiveOperation extends Model
{
    protected $primaryKey = 'code';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'code',
        'display_name',
        'description',
        'is_step_up_required',
        'allowed_factors_json',
        'step_up_token_ttl_seconds',
        'step_up_remember_minutes',
    ];

    protected function casts(): array
    {
        return [
            'display_name' => 'array',
            'is_step_up_required' => 'bool',
            'allowed_factors_json' => 'array',
            'step_up_token_ttl_seconds' => 'integer',
            'step_up_remember_minutes' => 'integer',
        ];
    }
}
