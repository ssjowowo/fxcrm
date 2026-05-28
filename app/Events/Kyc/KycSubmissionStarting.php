<?php

namespace App\Events\Kyc;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Fired when a KYC submission begins for a subject. M2.3 will dispatch this.
 * In M1 we only declare the contract + the AutoConvertOnKycStart listener.
 */
class KycSubmissionStarting
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly Model $subject,
        public readonly ?string $kycProviderCode = null,
    ) {
    }
}
