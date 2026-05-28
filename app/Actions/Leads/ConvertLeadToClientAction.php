<?php

namespace App\Actions\Leads;

use App\Actions\Activities\RecordSystemEventAction;
use App\Concerns\HasInlineAddress;
use App\Models\Brand;
use App\Models\Client;
use App\Models\Lead;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ConvertLeadToClientAction
{
    public function __construct(
        private readonly RecordSystemEventAction $recordSystemEvent,
    ) {
    }

    public function execute(Lead $lead): Client
    {
        return DB::transaction(function () use ($lead): Client {
            // Idempotent: already-converted leads return the existing client.
            $existing = Client::query()->where('lead_id', $lead->getKey())->first();
            if ($existing) {
                return $existing;
            }

            $brand = $lead->brand;
            if (! $brand instanceof Brand) {
                throw new \RuntimeException("Lead {$lead->getKey()} has no associated brand.");
            }

            Filament::setTenant($brand, isQuiet: true);

            $email = $lead->email ?: 'client+'.Str::uuid()->toString().'@'.parse_url(config('app.url'), PHP_URL_HOST);

            $address = [];
            foreach (HasInlineAddress::addressColumns() as $column) {
                $address[$column] = $lead->{$column};
            }

            $client = Client::create([
                'brand_id' => $brand->getKey(),
                'lead_id' => $lead->getKey(),
                'first_name' => $lead->first_name ?? 'Unknown',
                'last_name' => $lead->last_name ?? '',
                'email' => $email,
                'phone' => $lead->phone,
                'locale' => $brand->default_locale ?? 'en',
                'password' => Hash::make(Str::random(40)),
                'assigned_user_id' => $lead->assigned_user_id,
                ...$address,
                'tax_residence_country_codes_json' => $lead->tax_residence_country_codes_json,
                'is_us_tax_resident' => (bool) $lead->is_us_tax_resident,
            ]);

            $lead->forceFill(['status' => 'converted'])->save();

            $this->recordSystemEvent->record(
                eventCode: 'client.created_from_lead',
                subject: $client,
                brand: $brand,
                context: [
                    'lead_id' => $lead->getKey(),
                    'locale' => $client->locale,
                    'country_code' => $client->country_code,
                ],
            );

            return $client->fresh();
        });
    }
}
