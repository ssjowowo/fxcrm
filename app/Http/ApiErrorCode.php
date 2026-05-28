<?php

namespace App\Http;

enum ApiErrorCode: string
{
    case BAD_REQUEST = 'BAD_REQUEST';
    case UNAUTHENTICATED = 'UNAUTHENTICATED';
    case FORBIDDEN = 'FORBIDDEN';
    case NOT_FOUND = 'NOT_FOUND';
    case CONFLICT = 'CONFLICT';
    case RATE_LIMITED = 'RATE_LIMITED';
    case BRAND_NOT_FOUND = 'BRAND_NOT_FOUND';
    case IDEMPOTENCY_CONFLICT = 'IDEMPOTENCY_CONFLICT';
    case VALIDATION_FAILED = 'VALIDATION_FAILED';
    case INTERNAL_ERROR = 'INTERNAL_ERROR';
    case JURISDICTION_BLOCKED = 'JURISDICTION_BLOCKED';

    public function httpStatus(): int
    {
        return match ($this) {
            self::BAD_REQUEST => 400,
            self::UNAUTHENTICATED => 401,
            self::FORBIDDEN, self::JURISDICTION_BLOCKED => 403,
            self::NOT_FOUND, self::BRAND_NOT_FOUND => 404,
            self::CONFLICT, self::IDEMPOTENCY_CONFLICT => 409,
            self::VALIDATION_FAILED => 422,
            self::RATE_LIMITED => 429,
            self::INTERNAL_ERROR => 500,
        };
    }

    public function defaultMessage(): string
    {
        return match ($this) {
            self::BAD_REQUEST => 'Malformed request.',
            self::UNAUTHENTICATED => 'Authentication required.',
            self::FORBIDDEN => 'You do not have permission to perform this action.',
            self::NOT_FOUND => 'Resource not found.',
            self::CONFLICT => 'Resource conflict.',
            self::RATE_LIMITED => 'Too many requests.',
            self::BRAND_NOT_FOUND => 'Brand not found.',
            self::IDEMPOTENCY_CONFLICT => 'Idempotency key reused with a different payload.',
            self::VALIDATION_FAILED => 'Validation failed.',
            self::INTERNAL_ERROR => 'An unexpected error occurred.',
            self::JURISDICTION_BLOCKED => 'Service unavailable in your region.',
        };
    }
}
