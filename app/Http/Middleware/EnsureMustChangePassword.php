<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureMustChangePassword
{
    /**
     * Force staff users who still have the temporary password to the change-password page.
     *
     * Allowed routes are: the change-password page itself, logout, and
     * email-verification endpoints (so the two middleware can coexist without
     * causing a redirect loop).
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->must_change_password && $user->hasVerifiedEmail()) {
            $allowed = [
                'staff.force-change-password',
                'staff.force-change-password.update',
                'logout',
                'verification.notice',
                'verification.verify',
                'verification.send',
                'verification.status',
            ];

            if (! in_array($request->route()?->getName(), $allowed, true)) {
                return redirect()->route('staff.force-change-password');
            }
        }

        return $next($request);
    }
}
