<?php

namespace App\Models;

use App\Concerns\BelongsToBrand;
use App\States\FormSubmission\SubmissionState;
use Database\Factories\FormSubmissionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\ModelStates\HasStates;

class FormSubmission extends Model
{
    /** @use HasFactory<FormSubmissionFactory> */
    use BelongsToBrand, HasFactory, HasStates, SoftDeletes;

    protected $fillable = [
        'brand_id',
        'form_id',
        'version_at_submission',
        'subject_type',
        'subject_id',
        'status',
        'data_json',
        'submitted_at',
        'reviewed_by_user_id',
        'reviewed_at',
        'review_notes',
        'decision',
    ];

    protected function casts(): array
    {
        return [
            'status' => SubmissionState::class,
            'data_json' => 'array',
            'version_at_submission' => 'integer',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function form(): BelongsTo
    {
        return $this->belongsTo(Form::class);
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by_user_id');
    }
}
