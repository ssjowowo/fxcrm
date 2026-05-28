<?php

namespace App\Models;

use App\Concerns\BelongsToBrand;
use Database\Factories\DocumentRequirementFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentRequirement extends Model
{
    /** @use HasFactory<DocumentRequirementFactory> */
    use BelongsToBrand, HasFactory;

    protected $fillable = [
        'brand_id',
        'subject_type',
        'document_type_id',
        'purpose',
        'rules_json',
    ];

    protected function casts(): array
    {
        return [
            'rules_json' => 'array',
        ];
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function documentType(): BelongsTo
    {
        return $this->belongsTo(DocumentType::class);
    }
}
