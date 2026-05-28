<?php

namespace App\Models;

use Database\Factories\ScreeningMatchFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScreeningMatch extends Model
{
    /** @use HasFactory<ScreeningMatchFactory> */
    use HasFactory;

    public const STATUSES = ['open', 'reviewed', 'cleared_false_positive', 'confirmed_true_match'];

    protected $fillable = [
        'screening_record_id',
        'match_type',
        'listed_entity_name',
        'listed_entity_aliases_json',
        'listed_entity_source',
        'match_confidence',
        'match_details_json',
        'status',
        'reviewed_by_user_id',
        'reviewed_at',
        'review_notes',
        'action_taken_code',
    ];

    protected function casts(): array
    {
        return [
            'listed_entity_aliases_json' => 'array',
            'match_details_json' => 'array',
            'match_confidence' => 'float',
            'reviewed_at' => 'datetime',
        ];
    }

    public function screeningRecord(): BelongsTo
    {
        return $this->belongsTo(ScreeningRecord::class);
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by_user_id');
    }
}
