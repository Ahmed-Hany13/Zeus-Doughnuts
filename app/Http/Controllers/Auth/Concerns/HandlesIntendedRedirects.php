<?php

namespace App\Http\Controllers\Auth\Concerns;

use App\Models\User;
use Illuminate\Http\Request;

trait HandlesIntendedRedirects
{
    /**
     * Store the intended URL in session if not already set and is a safe internal URL.
     */
    protected function storeIntendedUrl(Request $request): void
    {
        if (session()->has('url.intended')) {
            $intended = session()->get('url.intended');
            if ($this->isSafeIntendedUrl($intended, $request)) {
                return;
            }
            session()->forget('url.intended');
        }

        $previous = session()->get('_previous.url') ?: $request->headers->get('referer');

        if ($previous && $this->isSafeIntendedUrl($previous, $request)) {
            session()->put('url.intended', $previous);
        }
    }

    /**
     * Determine if a URL is a safe internal redirect target.
     */
    protected function isSafeIntendedUrl(?string $url, Request $request): bool
    {
        if (empty($url)) {
            return false;
        }

        $parsed = parse_url($url);
        if ($parsed === false) {
            return false;
        }

        // Reject non-http(s) schemes if scheme is present
        if (isset($parsed['scheme']) && ! in_array(strtolower($parsed['scheme']), ['http', 'https'], true)) {
            return false;
        }

        // Only allow internal redirects (same host)
        if (isset($parsed['host'])) {
            if (strtolower($parsed['host']) !== strtolower($request->getHost())) {
                return false;
            }
        }

        $path = $parsed['path'] ?? '/';
        $path = '/'.ltrim($path, '/');

        // Never redirect back to /login or /register
        $excluded = ['/login', '/register'];
        foreach ($excluded as $exc) {
            if ($path === $exc || str_starts_with($path, $exc.'/')) {
                return false;
            }
        }

        return true;
    }

    /**
     * Sanitize existing intended URL before redirecting.
     */
    protected function sanitizeIntendedUrl(Request $request, ?User $user = null): void
    {
        $intended = session()->get('url.intended');
        if (! $intended) {
            return;
        }

        if (! $this->isSafeIntendedUrl($intended, $request)) {
            session()->forget('url.intended');

            return;
        }

        if ($user && ! $this->isUrlAccessibleForUser($intended, $user)) {
            session()->forget('url.intended');
        }
    }

    /**
     * Prevent redirecting a user to an intended URL their role cannot access.
     */
    protected function isUrlAccessibleForUser(string $url, User $user): bool
    {
        $parsed = parse_url($url);
        $path = '/'.ltrim($parsed['path'] ?? '/', '/');
        $path = rtrim($path, '/') ?: '/';

        if ($path === '/client' || str_starts_with($path, '/client/')) {
            return $user->isClient();
        }

        if ($user->isCashier()) {
            return $path === '/admin/orders'
                || preg_match('#^/admin/orders/\d+$#', $path) === 1
                || $path === '/admin/products';
        }

        if ($path === '/admin' || str_starts_with($path, '/admin/')) {
            return $user->isAdmin();
        }

        return true;
    }
}
