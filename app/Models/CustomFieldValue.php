<?php

namespace App\Models;

use Database\Factories\CustomFieldValueFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class CustomFieldValue extends Model
{
    /** @use HasFactory<CustomFieldValueFactory> */
    use HasFactory;

    protected $fillable = [
        'custom_field_id',
        'customizable_type',
        'customizable_id',
        'value_text',
        'value_number',
        'value_date',
        'value_boolean',
        'value_json',
    ];

    protected function casts(): array
    {
        return [
            'value_json' => 'array',
            'value_boolean' => 'bool',
            'value_date' => 'datetime',
            'value_number' => 'float',
        ];
    }

    public function customField(): BelongsTo
    {
        return $this->belongsTo(CustomField::class);
    }

    public function customizable(): MorphTo
    {
        return $this->morphTo();
    }

    public function getTypedValue(): mixed
    {
        return match ($this->customField?->type) {
            'text', 'textarea', 'email', 'phone', 'url', 'select' => $this->value_text,
            'number' => $this->value_number === null ? null : (float) $this->value_number,
            'boolean' => $this->value_boolean,
            'date', 'datetime' => $this->value_date,
            'multiselect', 'file' => $this->value_json,
            default => null,
        };
    }

    public function setTypedValue(mixed $value): void
    {
        $this->value_text = null;
        $this->value_number = null;
        $this->value_date = null;
        $this->value_boolean = null;
        $this->value_json = null;

        $type = $this->customField?->type;

        if ($value === null) {
            return;
        }

        match ($type) {
            'text', 'textarea', 'email', 'phone', 'url', 'select' => $this->value_text = (string) $value,
            'number' => $this->value_number = (float) $value,
            'boolean' => $this->value_boolean = (bool) $value,
            'date', 'datetime' => $this->value_date = $value instanceof \DateTimeInterface ? $value : new \DateTimeImmutable((string) $value),
            'multiselect', 'file' => $this->value_json = is_array($value) ? array_values($value) : [$value],
            default => null,
        };
    }
}
