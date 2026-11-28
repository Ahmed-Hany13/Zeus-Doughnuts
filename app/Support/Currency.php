<?php

namespace App\Support;

class Currency
{
    public const CODE = 'EGP';

    /**
     * Format a numeric amount as currency with the shared EGP suffix.
     */
    public static function format(float|int|string|null $amount, bool $includeCode = true): string
    {
        $formatted = number_format((float) ($amount ?? 0), 2);

        return $includeCode ? "{$formatted} " . self::CODE : $formatted;
    }

    /**
     * Get the ISO currency code.
     */
    public static function code(): string
    {
        return self::CODE;
    }
}
