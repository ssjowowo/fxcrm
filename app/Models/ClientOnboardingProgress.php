<?php

namespace App\Models;

use App\Concerns\BelongsToBrand;
use Database\Factories\ClientOnboardingProgressFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientOnboardingProgress extends Model
{
    /** @use HasFactory<ClientOnboardingProgressFactory> */
    use BelongsToBrand, HasFactory;

    protected $table = 'client_onboarding_progress';

    public const STATUSES = ['in_progress', 'completed', 'abandoned'];

    protected $fillable = [
        'brand_id',
        'client_id',
        'flow_id',
        'flow_version_at_entry',
        'current_step_index',
        'completed_steps_json',
        'status',
        'entered_at',
        'completed_at',
        'last_activity_at',
    ];

    protected function casts(): array
    {
        return [
            'completed_steps_json' => 'array',
            'flow_version_at_entry' => 'integer',
            'current_step_index' => 'integer',
            'entered_at' => 'datetime',
            'completed_at' => 'datetime',
            'last_activity_at' => 'datetime',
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

    public function flow(): BelongsTo
    {
        return $this->belongsTo(OnboardingFlow::class, 'flow_id');
    }
}
