<?php

namespace App\Models;

use App\Concerns\BelongsToBrand;
use Database\Factories\OnboardingFlowFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class OnboardingFlow extends Model
{
    /** @use HasFactory<OnboardingFlowFactory> */
    use BelongsToBrand, HasFactory, SoftDeletes;

    public const STEP_TYPES = ['form_submission', 'document_upload', 'kyc_verification', 'consent_acceptance'];

    protected $fillable = [
        'brand_id',
        'code',
        'name',
        'description',
        'version',
        'steps_json',
        'entry_rules_json',
        'priority',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'name' => 'array',
            'description' => 'array',
            'steps_json' => 'array',
            'entry_rules_json' => 'array',
            'version' => 'integer',
            'priority' => 'integer',
            'is_active' => 'bool',
        ];
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function progress(): HasMany
    {
        return $this->hasMany(ClientOnboardingProgress::class, 'flow_id');
    }

    public function label(?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $names = $this->name ?? [];

        return $names[$locale] ?? $names['en'] ?? ($names[array_key_first($names) ?? 'en'] ?? $this->code);
    }

    /** @return array<int, array<string, mixed>> */
    public function steps(): array
    {
        return array_values($this->steps_json ?? []);
    }
}
