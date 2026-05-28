<?php

namespace App\Models;

use App\Concerns\BelongsToBrand;
use Database\Factories\ScreeningRecordFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ScreeningRecord extends Model
{
    /** @use HasFactory<ScreeningRecordFactory> */
    use BelongsToBrand, HasFactory;

    public const TYPES = ['sanctions', 'pep', 'adverse_media'];

    protected $fillable = [
        'brand_id',
        'subject_type',
        'subject_id',
        'screening_type',
        'data_source',
        'provider_code',
        'source_reference',
        'status',
        'result_summary_json',
        'raw_result_encrypted_json',
        'match_count',
        'highest_match_confidence',
        'screened_at',
        'next_screening_due_at',
        'triggered_by',
    ];

    protected function casts(): array
    {
        return [
            'result_summary_json' => 'array',
            'raw_result_encrypted_json' => 'encrypted:array',
            'match_count' => 'integer',
            'highest_match_confidence' => 'float',
            'screened_at' => 'datetime',
            'next_screening_due_at' => 'datetime',
        ];
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function matches(): HasMany
    {
        return $this->hasMany(ScreeningMatch::class);
    }
}
