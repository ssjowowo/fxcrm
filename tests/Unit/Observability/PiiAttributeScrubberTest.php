<?php

namespace Tests\Unit\Observability;

use App\Support\Observability\PiiAttributeScrubber;
use PHPUnit\Framework\TestCase;

class PiiAttributeScrubberTest extends TestCase
{
    public function test_password_keys_are_redacted(): void
    {
        $out = PiiAttributeScrubber::scrub([
            'username' => 'alice',
            'password' => 'super-secret',
            'PASSWORD' => 'caps',
        ]);

        $this->assertSame('[REDACTED]', $out['password']);
        $this->assertSame('[REDACTED]', $out['PASSWORD']);
        $this->assertSame('alice', $out['username']);
    }

    public function test_token_and_authorization_redacted(): void
    {
        $out = PiiAttributeScrubber::scrub([
            'api_token' => 'plain',
            'authorization' => 'Bearer xyz',
            'cookie' => 'session=abc',
        ]);

        $this->assertSame('[REDACTED]', $out['api_token']);
        $this->assertSame('[REDACTED]', $out['authorization']);
        $this->assertSame('[REDACTED]', $out['cookie']);
    }

    public function test_email_strings_are_partially_masked(): void
    {
        $out = PiiAttributeScrubber::scrub(['contact' => 'alice@example.com']);
        $this->assertSame('a***@example.com', $out['contact']);
    }

    public function test_deep_nested_redaction(): void
    {
        $out = PiiAttributeScrubber::scrub([
            'user' => [
                'profile' => [
                    'password' => 'inner',
                    'name' => 'Alice',
                ],
            ],
        ]);

        $this->assertSame('[REDACTED]', $out['user']['profile']['password']);
        $this->assertSame('Alice', $out['user']['profile']['name']);
    }

    public function test_non_pii_left_untouched(): void
    {
        $input = [
            'count' => 42,
            'flag' => true,
            'list' => [1, 2, 3],
            'note' => 'hello world',
        ];

        $this->assertSame($input, PiiAttributeScrubber::scrub($input));
    }
}
