<?php

namespace App\Models;

use App\Concerns\BelongsToBrand;
use App\Concerns\HasCustomFields;
use Database\Factories\NoteFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Note extends Model
{
    /** @use HasFactory<NoteFactory> */
    use BelongsToBrand, HasCustomFields, HasFactory, SoftDeletes;

    protected $fillable = [
        'brand_id', 'subject_type', 'subject_id', 'created_by_user_id', 'body', 'pinned_at',
    ];

    protected function casts(): array
    {
        return ['pinned_at' => 'datetime'];
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }
}
