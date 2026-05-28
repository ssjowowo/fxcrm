<?php

namespace App\Listeners\Conversion;

use App\Actions\Leads\ConvertLeadToClientAction;
use App\Events\Kyc\KycSubmissionStarting;
use App\Models\Lead;

class AutoConvertOnKycStart
{
    public function __construct(
        private readonly ConvertLeadToClientAction $convert,
    ) {
    }

    public function handle(KycSubmissionStarting $event): void
    {
        if ($event->subject instanceof Lead) {
            $this->convert->execute($event->subject);
        }
    }
}
