<?php

namespace App\Models;

use App\Concerns\BelongsToBrand;
use App\Concerns\HasCustomFields;
use Database\Factories\TaskFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Task extends Model
{
    /** @use HasFactory<TaskFactory> */
    use BelongsToBrand, HasCustomFields, HasFactory, SoftDeletes;

    public const STATUSES = ['todo', 'in_progress', 'done', 'cancelled'];

    public const PRIORITIES = ['low', 'normal', 'high', 'urgent'];

    public const ALLOWED_TRANSITIONS = [
        'todo' => ['in_progress', 'cancelled'],
        'in_progress' => ['done', 'cancelled', 'todo'],
        'done' => ['cancelled'],
        'cancelled' => [],
    ];

    protected $fillable = [
        'brand_id', 'subject_type', 'subject_id',
        'created_by_user_id', 'assigned_to_user_id',
        'title', 'body', 'priority', 'status',
        'due_at', 'completed_at', 'completed_by_user_id', 'kanban_position',
    ];

    protected function casts(): array
    {
        return [
            'due_at' => 'datetime',
            'completed_at' => 'datetime',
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

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to_user_id');
    }

    public function transitionTo(string $newStatus): self
    {
        $allowed = self::ALLOWED_TRANSITIONS[$this->status] ?? [];
        if (! in_array($newStatus, $allowed, true)) {
            throw new \DomainException("Cannot transition task from '{$this->status}' to '{$newStatus}'.");
        }

        $this->status = $newStatus;
        if ($newStatus === 'done') {
            $this->completed_at = now();
            $this->completed_by_user_id = auth()->id();
        }
        $this->save();

        return $this;
    }

    public function getIsOverdueAttribute(): bool
    {
        return $this->due_at && $this->due_at->isPast() && ! in_array($this->status, ['done', 'cancelled'], true);
    }
}
