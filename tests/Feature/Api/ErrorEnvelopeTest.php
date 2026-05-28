<?php

namespace Tests\Feature\Api;

use App\Exceptions\ApiException;
use App\Http\ApiErrorCode;
use Tests\TestCase;

class ErrorEnvelopeTest extends TestCase
{
    public function test_envelope_includes_code_message_details_request_id(): void
    {
        $exception = new ApiException(
            ApiErrorCode::VALIDATION_FAILED,
            'Field X is required.',
            ['errors' => ['x' => ['required']]],
        );

        $response = $exception->toResponse(request());
        $body = $response->getData(true);

        $this->assertSame('VALIDATION_FAILED', $body['error']['code']);
        $this->assertSame('Field X is required.', $body['error']['message']);
        $this->assertSame(['errors' => ['x' => ['required']]], $body['error']['details']);
        $this->assertArrayHasKey('request_id', $body['error']);
    }

    public function test_api_error_code_maps_to_http_status(): void
    {
        $this->assertSame(400, ApiErrorCode::BAD_REQUEST->httpStatus());
        $this->assertSame(401, ApiErrorCode::UNAUTHENTICATED->httpStatus());
        $this->assertSame(403, ApiErrorCode::FORBIDDEN->httpStatus());
        $this->assertSame(404, ApiErrorCode::BRAND_NOT_FOUND->httpStatus());
        $this->assertSame(409, ApiErrorCode::IDEMPOTENCY_CONFLICT->httpStatus());
        $this->assertSame(422, ApiErrorCode::VALIDATION_FAILED->httpStatus());
        $this->assertSame(429, ApiErrorCode::RATE_LIMITED->httpStatus());
        $this->assertSame(500, ApiErrorCode::INTERNAL_ERROR->httpStatus());
    }
}
