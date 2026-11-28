<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Add baseline HTTP security headers to all responses.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        if (! app()->isLocal()) {
            $response->headers->set(
                'Content-Security-Policy',
                "default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://fonts.bunny.net; font-src 'self' https://fonts.gstatic.com https://fonts.bunny.net data:; img-src 'self' data: blob:; connect-src 'self'; frame-ancestors 'self'; base-uri 'self'; form-action 'self';"
            );
        }

        // HSTS — only in production/non-local over HTTPS
        if ($request->isSecure() && ! app()->isLocal()) {
            $maxAge = (int) config('security.hsts.max_age', 300);

            if ($maxAge > 0) {
                $hsts = "max-age={$maxAge}";

                if (config('security.hsts.include_subdomains', false)) {
                    $hsts .= '; includeSubDomains';
                }

                $response->headers->set('Strict-Transport-Security', $hsts);
            }
        }

        return $response;
    }
}
