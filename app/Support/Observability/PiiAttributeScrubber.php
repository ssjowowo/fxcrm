<?php

namespace App\Support\Observability;

class PiiAttributeScrubber
{
    public const REDACTED = '[REDACTED]';

    public const BLOCKED_KEYS = [
        'password',
        'password_confirmation',
        'token',
        'api_token',
        'access_token',
        'refresh_token',
        'secret',
        'client_secret',
        'credit_card',
        'card_number',
        'cvv',
        'cvc',
        'ssn',
        'tax_id',
        'national_id',
        'authorization',
        'cookie',
        'set-cookie',
        'x-api-key',
    ];

    public static function scrub(array $context): array
    {
        return self::walk($context);
    }

    private static function walk(array $data): array
    {
        $result = [];
        foreach ($data as $key => $value) {
            if (is_string($key) && in_array(strtolower($key), self::BLOCKED_KEYS, true)) {
                $result[$key] = self::REDACTED;

                continue;
            }

            if (is_array($value)) {
                $result[$key] = self::walk($value);

                continue;
            }

            if (is_string($value) && filter_var($value, FILTER_VALIDATE_EMAIL)) {
                $result[$key] = self::maskEmail($value);

                continue;
            }

            $result[$key] = $value;
        }

        return $result;
    }

    public static function maskEmail(string $email): string
    {
        return (string) preg_replace('/(.).+?(@.+)/', '$1***$2', $email);
    }
}
