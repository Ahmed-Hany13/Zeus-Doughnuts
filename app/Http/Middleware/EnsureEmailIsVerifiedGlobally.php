<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureEmailIsVerifiedGlobally
{
    /**
     * Block unverified non-admin users from accessing the site until verified.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->isAdmin() && ! $user->hasVerifiedEmail()) {
            $allowed = [
                'verification.notice',
                'verification.send',
                'verification.verify',
                'verification.status',
                'logout',
            ];

            if (! in_array($request->route()?->getName(), $allowed, true)) {
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json([
                        'message' => 'Please verify your email address before continuing.',
                        'verification_url' => route('verification.notice'),
                    ], 403);
                }

                return redirect()->route('verification.notice');
            }
        }

        return $next($request);
    }
}
