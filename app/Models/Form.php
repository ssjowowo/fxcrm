<?php

namespace App\Models;

use App\Concerns\BelongsToBrand;
use Database\Factories\FormFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Form extends Model
{
    /** @use HasFactory<FormFactory> */
    use BelongsToBrand, HasFactory, SoftDeletes;

    public const STATUSES = ['draft', 'published', 'archived'];

    public const FIELD_TYPES = [
        'text', 'textarea', 'number', 'email', 'phone', 'url',
        'select', 'multiselect', 'boolean', 'date', 'datetime', 'file', 'address',
    ];

    protected $fillable = [
        'brand_id',
        'code',
        'name',
        'description',
        'version',
        'status',
        'field_definitions_json',
        'submission_workflow_json',
        'visibility_rules_json',
        'mandatory_rules_json',
        'structure_json',
        'is_compliance_tagged',
    ];

    protected function casts(): array
    {
        return [
            'name' => 'array',
            'description' => 'array',
            'field_definitions_json' => 'array',
            'submission_workflow_json' => 'array',
            'visibility_rules_json' => 'array',
            'mandatory_rules_json' => 'array',
            'structure_json' => 'array',
            'version' => 'integer',
            'is_compliance_tagged' => 'bool',
        ];
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(FormSubmission::class);
    }

    public function label(?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $names = $this->name ?? [];

        return $names[$locale] ?? $names['en'] ?? ($names[array_key_first($names) ?? 'en'] ?? $this->code);
    }

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }

    /** @return array<int, array<string, mixed>> */
    public function fields(): array
    {
        return collect($this->field_definitions_json ?? [])
            ->sortBy('position')
            ->values()
            ->all();
    }

    /** @return array<string, array<string, mixed>> */
    public function fieldsByCode(): array
    {
        return collect($this->fields())
            ->keyBy('field_code')
            ->all();
    }

    /** @return array<int, array<string, mixed>> */
    public function steps(): array
    {
        return $this->structure_json['steps'] ?? [];
    }
}
