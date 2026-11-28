<?php

namespace App\Support;

use Illuminate\Http\Request;

final class CustomBoxReturnUrl
{
    public static function sessionKey(string $productSlug): string
    {
        return 'box_return_url.'.$productSlug;
    }

    public static function toRelativePath(?string $url, Request $request): ?string
    {
        if (! $url || preg_match('/[\x00-\x20\x7f\\\\]/', $url)) {
            return null;
        }

        $parts = parse_url($url);

        if ($parts === false) {
            return null;
        }

        if (isset($parts['scheme']) || isset($parts['host'])) {
            $scheme = strtolower($parts['scheme'] ?? '');

            if (
                ! isset($parts['host'])
                || ! in_array($scheme, ['http', 'https'], true)
                || isset($parts['user'])
                || isset($parts['pass'])
                || strcasecmp($parts['host'], $request->getHost()) !== 0
                || $scheme !== strtolower($request->getScheme())
            ) {
                return null;
            }

            $port = $parts['port'] ?? ($scheme === 'https' ? 443 : 80);

            if ((int) $port !== $request->getPort()) {
                return null;
            }
        } elseif (! str_starts_with($url, '/') || str_starts_with($url, '//')) {
            return null;
        }

        $path = $parts['path'] ?? '/';

        if (! str_starts_with($path, '/') || str_starts_with($path, '//')) {
            return null;
        }

        return $path
            .(isset($parts['query']) ? '?'.$parts['query'] : '')
            .(isset($parts['fragment']) ? '#'.$parts['fragment'] : '');
    }
}
