<?php

namespace Tests\Unit\Support;

use App\Support\Format;
use Carbon\Carbon;
use Tests\TestCase;

class FormatTest extends TestCase
{
    public function test_money_uses_locale_specific_formatting(): void
    {
        $en = Format::money(1234.5, 'USD', 'en_US');
        $de = Format::money(1234.5, 'EUR', 'de_DE');

        $this->assertStringContainsString('1,234.50', $en);
        $this->assertStringContainsString('1.234,50', $de);
    }

    public function test_number_respects_locale(): void
    {
        $en = Format::number(1234567, 'en_US');
        $de = Format::number(1234567, 'de_DE');

        $this->assertSame('1,234,567', $en);
        $this->assertSame('1.234.567', $de);
    }

    public function test_date_uses_locale_format(): void
    {
        $date = Carbon::create(2026, 3, 14, 9, 26);
        $formatted = Format::date($date, 'en_US');

        $this->assertStringContainsString('2026', $formatted);
    }
}
