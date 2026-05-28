<?php

namespace App\Models;

use App\Concerns\BelongsToBrand;
use App\States\KycSubmission\KycState;
use Database\Factories\KycSubmissionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KycSubmission extends Model
{
    /** @use HasFactory<KycSubmissionFactory> */
    use BelongsToBrand, HasFactory;

    protected $fillable = [
        'brand_id',
        'client_id',
        'kyc_configuration_id',
        'external_request_id',
        'status',
        'raw_result_encrypted_json',
        'finalized_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => KycState::class,
            'raw_result_encrypted_json' => 'encrypted:array',
            'finalized_at' => 'datetime',
        ];
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function configuration(): BelongsTo
    {
        return $this->belongsTo(KycConfiguration::class, 'kyc_configuration_id');
    }
}
