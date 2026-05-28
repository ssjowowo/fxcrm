<?php

namespace App\Actions\Leads;

use App\Actions\Activities\RecordSystemEventAction;
use App\Models\Brand;
use App\Models\Lead;
use App\Models\LeadAttribution;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CaptureLeadAction
{
    public function __construct(
        private readonly RecordSystemEventAction $recordSystemEvent,
    ) {
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function execute(Brand $brand, array $payload, ?Request $request = null): Lead
    {
        return DB::transaction(function () use ($brand, $payload, $request) {
            Filament::setTenant($brand, isQuiet: true);

            $lead = Lead::create([
                'brand_id' => $brand->getKey(),
                'first_name' => $payload['first_name'] ?? null,
                'last_name' => $payload['last_name'] ?? null,
                'email' => $payload['email'] ?? null,
                'phone' => $payload['phone'] ?? null,
                'country_code' => $payload['country_code'] ?? null,
                'status' => 'new',
            ]);

            LeadAttribution::create([
                'lead_id' => $lead->getKey(),
                'brand_id' => $brand->getKey(),
                'utm_source' => $payload['utm_source'] ?? null,
                'utm_medium' => $payload['utm_medium'] ?? null,
                'utm_campaign' => $payload['utm_campaign'] ?? null,
                'utm_content' => $payload['utm_content'] ?? null,
                'utm_term' => $payload['utm_term'] ?? null,
                'referrer' => $payload['referrer'] ?? null,
                'landing_page' => $payload['landing_page'] ?? null,
                'partner_click_id' => $payload['partner_click_id'] ?? null,
                'ip_hash' => self::hashIp($request?->ip(), $brand),
                'user_agent' => $request?->userAgent(),
                'cookie_id_hash' => isset($payload['cookie_id']) ? self::hashCookie($payload['cookie_id'], $brand) : null,
                'captured_at' => now(),
            ]);

            $this->recordSystemEvent->record(
                eventCode: 'lead.captured',
                subject: $lead,
                brand: $brand,
                actor: null,
                context: array_intersect_key($payload, array_flip([
                    'utm_source', 'utm_medium', 'utm_campaign', 'country_code',
                ])),
            );

            return $lead->fresh();
        });
    }

    public static function hashIp(?string $ip, Brand $brand): ?string
    {
        if (! $ip) {
            return null;
        }

        return hash('sha256', $ip.':'.$brand->getKey().':'.config('app.key'));
    }

    public static function hashCookie(string $cookieId, Brand $brand): string
    {
        return hash('sha256', $cookieId.':'.$brand->getKey().':'.config('app.key'));
    }
}
