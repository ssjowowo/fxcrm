<?php

namespace App\Models;

use App\Concerns\BelongsToBrand;
use App\States\Document\DocumentState;
use Database\Factories\DocumentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\ModelStates\HasStates;

class Document extends Model implements HasMedia
{
    /** @use HasFactory<DocumentFactory> */
    use BelongsToBrand, HasFactory, HasStates, InteractsWithMedia, SoftDeletes;

    public const PURPOSES = [
        'identity_proof', 'proof_of_address', 'source_of_funds',
        'bank_statement', 'corporate_doc', 'other',
    ];

    protected $fillable = [
        'brand_id',
        'document_type_id',
        'subject_type',
        'subject_id',
        'purpose',
        'status',
        'uploaded_at',
        'reviewed_at',
        'reviewed_by_user_id',
        'rejection_reason',
        'expiry_date',
        'parent_document_id',
    ];

    protected function casts(): array
    {
        return [
            'status' => DocumentState::class,
            'uploaded_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'expiry_date' => 'date',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('document')->singleFile();
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function documentType(): BelongsTo
    {
        return $this->belongsTo(DocumentType::class);
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by_user_id');
    }

    public function parentDocument(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'parent_document_id');
    }
}
