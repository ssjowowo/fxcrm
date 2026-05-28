<?php

namespace App\Models;

use App\Concerns\BelongsToBrand;
use Database\Factories\DocumentTypeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class DocumentType extends Model
{
    /** @use HasFactory<DocumentTypeFactory> */
    use BelongsToBrand, HasFactory, SoftDeletes;

    protected $fillable = [
        'brand_id',
        'code',
        'name',
        'description',
        'allowed_mime_types_json',
        'max_size_bytes',
        'requires_expiry',
        'expiry_warning_days',
    ];

    protected function casts(): array
    {
        return [
            'name' => 'array',
            'description' => 'array',
            'allowed_mime_types_json' => 'array',
            'max_size_bytes' => 'integer',
            'requires_expiry' => 'bool',
            'expiry_warning_days' => 'integer',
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
