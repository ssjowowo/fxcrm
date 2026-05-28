<?php

namespace App\Models;

use App\Concerns\BelongsToBrand;
use Database\Factories\ModelLayoutFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ModelLayout extends Model
{
    /** @use HasFactory<ModelLayoutFactory> */
    use BelongsToBrand, HasFactory, SoftDeletes;

    public const CONTEXTS = ['form', 'table', 'infolist'];

    protected $fillable = [
        'brand_id',
        'model_type',
        'context',
        'role',
        'schema_json',
        'is_default',
    ];

    protected function casts(): array
    {
        return [
            'schema_json' => 'array',
            'is_default' => 'bool',
        ];
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }
}
