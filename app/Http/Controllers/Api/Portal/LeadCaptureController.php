<?php

namespace App\Http\Controllers\Api\Portal;

use App\Actions\Activities\RecordSystemEventAction;
use App\Actions\Leads\CaptureLeadAction;
use App\Exceptions\ApiException;
use App\Http\ApiErrorCode;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Portal\LeadCaptureRequest;
use App\Models\Brand;
use App\Services\JurisdictionResolver;
use Illuminate\Http\JsonResponse;

class LeadCaptureController extends Controller
{
    public function __invoke(
        LeadCaptureRequest $request,
        CaptureLeadAction $capture,
        RecordSystemEventAction $recordEvent,
        JurisdictionResolver $jurisdictions,
    ): JsonResponse {
        $brand = $request->attributes->get('brand');

        if (! $brand instanceof Brand) {
            throw new ApiException(ApiErrorCode::BRAND_NOT_FOUND);
        }

        $payload = $request->validated();
        $countryCode = strtoupper((string) $payload['country_code']);

        if ($jurisdictions->isBlocked($countryCode, $brand)) {
            $recordEvent->record(
                eventCode: 'lifecycle.registration_blocked',
                brand: $brand,
                context: [
                    'country_code' => $countryCode,
                    'email' => $payload['email'] ?? null,
                    'ip_hash' => CaptureLeadAction::hashIp($request->ip(), $brand),
                ],
            );

            throw new ApiException(ApiErrorCode::JURISDICTION_BLOCKED);
        }

        $payload['country_code'] = $countryCode;
        $lead = $capture->execute($brand, $payload, $request);

        return response()->json([
            'lead_id' => $lead->getKey(),
        ], 201);
    }
}
