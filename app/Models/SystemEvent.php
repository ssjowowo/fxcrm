<?php

namespace App\Models;

use App\Concerns\BelongsToBrand;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class SystemEvent extends Model
{
    use BelongsToBrand;

    public $timestamps = false;

    protected $fillable = [
        'brand_id',
        'subject_type',
        'subject_id',
        'event_code',
        'actor_user_id',
        'context_json',
        'occurred_at',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
            'created_at' => 'datetime',
            'context_json' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (SystemEvent $event): void {
            $event->created_at ??= now();
            $event->occurred_at ??= now();
        });
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}
