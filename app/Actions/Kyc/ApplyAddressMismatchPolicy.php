<?php

namespace App\Actions\Kyc;

use App\Actions\Activities\RecordSystemEventAction;
use App\Models\Client;
use App\Models\KycConfiguration;

class ApplyAddressMismatchPolicy
{
    public function __construct(
        private readonly RecordSystemEventAction $recordEvent,
    ) {
    }

    /**
     * Compare the KYC-returned address to the client's stated address and act
     * per the configured policy. $kycAddress is the normalized provider address.
     *
     * @param  array<string, mixed>|null  $kycAddress
     */
    public function execute(Client $client, KycConfiguration $config, ?array $kycAddress): void
    {
        if (empty($kycAddress)) {
            return;
        }

        $statedLine1 = (string) $client->address_line_1;
        $kycLine1 = (string) ($kycAddress['street'] ?? $kycAddress['address_line_1'] ?? '');

        if ($kycLine1 === '' || $this->normalize($statedLine1) === $this->normalize($kycLine1)) {
            return; // No mismatch.
        }

        match ($config->kyc_address_mismatch_policy) {
            'auto_overwrite_with_kyc_address' => $this->overwrite($client, $kycAddress),
            default => $this->flag($client, $kycAddress),
        };
    }

    private function flag(Client $client, array $kycAddress): void
    {
        $this->recordEvent->record(
            eventCode: 'client.residential_address_kyc_mismatch',
            subject: $client,
            context: ['kyc_address' => $kycAddress, 'stated_address_line_1' => $client->address_line_1],
        );
    }

    private function overwrite(Client $client, array $kycAddress): void
    {
        // First save the new address. The HasInlineAddress trait resets the
        // verification status to 'unverified' whenever address columns change.
        $client->forceFill([
            'address_line_1' => $kycAddress['street'] ?? $kycAddress['address_line_1'] ?? $client->address_line_1,
            'city' => $kycAddress['town'] ?? $kycAddress['city'] ?? $client->city,
            'postal_code' => $kycAddress['postCode'] ?? $kycAddress['postal_code'] ?? $client->postal_code,
            'country_code' => $kycAddress['country'] ?? $client->country_code,
        ])->save();

        // Then mark verified-by-KYC in a separate save (address columns no
        // longer dirty, so the trait's reset hook does not fire).
        $client->forceFill([
            'address_verification_status' => 'verified_by_kyc_provider',
            'address_verified_at' => now(),
        ])->save();

        $this->recordEvent->record(
            eventCode: 'lifecycle.address_updated_from_id_document',
            subject: $client,
            context: ['kyc_address' => $kycAddress],
        );
    }

    private function normalize(string $value): string
    {
        return strtolower(trim(preg_replace('/\s+/', ' ', $value) ?? ''));
    }
}
