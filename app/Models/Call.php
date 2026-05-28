<?php

namespace App\Models;

use App\Concerns\BelongsToBrand;
use App\Concerns\HasCustomFields;
use Database\Factories\CallFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Call extends Model implements HasMedia
{
    /** @use HasFactory<CallFactory> */
    use BelongsToBrand, HasCustomFields, HasFactory, InteractsWithMedia, SoftDeletes;

    protected $fillable = [
        'brand_id', 'subject_type', 'subject_id', 'agent_user_id',
        'direction', 'started_at', 'ended_at', 'outcome',
        'summary', 'recording_media_uuid',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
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

    public function agent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'agent_user_id');
    }

    public function getDurationSecondsAttribute(): ?int
    {
        if (! $this->started_at || ! $this->ended_at) {
            return null;
        }

        return (int) $this->started_at->diffInSeconds($this->ended_at);
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('recordings')
            ->acceptsMimeTypes(['audio/mpeg', 'audio/wav', 'audio/webm', 'audio/x-m4a']);
    }
}
