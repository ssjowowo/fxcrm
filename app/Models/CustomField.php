<?php

namespace App\Models;

use App\Concerns\BelongsToBrand;
use Database\Factories\CustomFieldFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CustomField extends Model
{
    /** @use HasFactory<CustomFieldFactory> */
    use BelongsToBrand, HasFactory, SoftDeletes;

    public const TYPES = [
        'text', 'textarea', 'number', 'email', 'phone', 'url',
        'select', 'multiselect', 'boolean', 'date', 'datetime', 'file',
    ];

    protected $fillable = [
        'brand_id',
        'model_type',
        'code',
        'label_translatable_json',
        'description_translatable_json',
        'type',
        'config_json',
        'validation_rules_json',
        'default_value',
        'is_required',
        'is_visible_in_table',
        'position',
        'section',
        'column_span',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'label_translatable_json' => 'array',
            'description_translatable_json' => 'array',
            'config_json' => 'array',
            'validation_rules_json' => 'array',
            'is_required' => 'bool',
            'is_visible_in_table' => 'bool',
            'is_active' => 'bool',
        ];
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function values(): HasMany
    {
        return $this->hasMany(CustomFieldValue::class);
    }

    public function label(?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $labels = $this->label_translatable_json ?? [];

        return $labels[$locale]
            ?? $labels['en']
            ?? ($labels[array_key_first($labels) ?? 'en'] ?? $this->code);
    }
}
