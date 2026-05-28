<?php

namespace App\Support;

use DateTimeInterface;
use IntlDateFormatter;
use NumberFormatter;

class Format
{
    public static function money(float|int $amount, string $currency, ?string $locale = null): string
    {
        $locale = $locale ?? app()->getLocale();
        $formatter = new NumberFormatter($locale, NumberFormatter::CURRENCY);

        return (string) $formatter->formatCurrency((float) $amount, strtoupper($currency));
    }

    public static function number(float|int $value, ?string $locale = null, int $decimals = 0): string
    {
        $locale = $locale ?? app()->getLocale();
        $formatter = new NumberFormatter($locale, NumberFormatter::DECIMAL);
        $formatter->setAttribute(NumberFormatter::MIN_FRACTION_DIGITS, $decimals);
        $formatter->setAttribute(NumberFormatter::MAX_FRACTION_DIGITS, max($decimals, 2));

        return (string) $formatter->format($value);
    }

    public static function date(DateTimeInterface $date, ?string $locale = null, int $dateFormat = IntlDateFormatter::MEDIUM, int $timeFormat = IntlDateFormatter::NONE): string
    {
        $locale = $locale ?? app()->getLocale();
        $formatter = new IntlDateFormatter($locale, $dateFormat, $timeFormat);

        return (string) $formatter->format($date);
    }

    public static function dateTime(DateTimeInterface $date, ?string $locale = null): string
    {
        return self::date($date, $locale, IntlDateFormatter::MEDIUM, IntlDateFormatter::SHORT);
    }
}
