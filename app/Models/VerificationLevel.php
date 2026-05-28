<?php

namespace App\Models;

use App\Concerns\BelongsToBrand;
use Database\Factories\VerificationLevelFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VerificationLevel extends Model
{
    /** @use HasFactory<VerificationLevelFactory> */
    use BelongsToBrand, HasFactory;

    protected $fillable = [
        'brand_id',
        'code',
        'name',
        'priority',
        'required_documents_json',
        'required_form_codes_json',
    ];

    protected function casts(): array
    {
        return [
            'name' => 'array',
            'priority' => 'integer',
            'required_documents_json' => 'array',
            'required_form_codes_json' => 'array',
        ];
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function label(?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $names = $this->name ?? [];

        return $names[$locale] ?? $names['en'] ?? ($names[array_key_first($names) ?? 'en'] ?? $this->code);
    }
}
