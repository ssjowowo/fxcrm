<?php

namespace App\Domain\Kyc\Contracts;

use App\Domain\Kyc\DTO\AmlResult;
use App\Models\Client;

interface SupportsAmlScreening
{
    public function runAmlScreening(Client $client): AmlResult;
}
