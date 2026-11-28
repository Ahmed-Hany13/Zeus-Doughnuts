<?php

$rawTrustedProxies = env('TRUSTED_PROXIES', '');

$trustedProxies = $rawTrustedProxies === '*'
    ? '*'
    : array_values(array_filter(array_map('trim', explode(',', (string) $rawTrustedProxies))));

return [
    /*
    |--------------------------------------------------------------------------
    | Trusted Proxies
    |--------------------------------------------------------------------------
    |
    | Comma-separated list of proxy IPs or CIDR ranges (e.g. Cloudflare IPs).
    | Defaults to an empty array (no proxies trusted).
    |
    */
    'trusted_proxies' => $trustedProxies,

    /*
    |--------------------------------------------------------------------------
    | HTTP Strict Transport Security (HSTS)
    |--------------------------------------------------------------------------
    |
    | Applied only on HTTPS requests outside the local environment.
    |
    */
    'hsts' => [
        'max_age' => max(0, (int) env('HSTS_MAX_AGE', 300)),
        'include_subdomains' => filter_var(env('HSTS_INCLUDE_SUBDOMAINS', false), FILTER_VALIDATE_BOOLEAN),
    ],
];
