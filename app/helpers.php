<?php

use App\Support\Currency;

if (! function_exists('format_currency')) {
    /**
     * Format a given number into the unified currency format.
     */
    function format_currency(float|int|string|null $amount, bool $includeCode = true): string
    {
        return Currency::format($amount, $includeCode);
    }
}
