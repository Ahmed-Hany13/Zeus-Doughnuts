<?php

namespace App\Http\Middleware;

use App\Services\AdminAuditLogger;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function __construct(private readonly AdminAuditLogger $auditLogger) {}

    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if (! $user->isActive()) {
            Auth::guard('web')->logout();

            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'message' => 'Your account has been deactivated.',
                ], 401);
            }

            return redirect()->route('login')
                ->with('error', 'Your account has been deactivated. Please contact an administrator.');
        }

        if (! in_array($user->role, $roles, true)) {
            if ($request->is('admin') || $request->is('admin/*')) {
                $this->auditLogger->log(
                    'access_denied',
                    'Route',
                    ['path' => '/'.$request->path(), 'method' => $request->method()],
                    ['required_roles' => $roles],
                    null,
                    $request
                );
            }

            abort(403, 'Unauthorized action.');
        }

        return $next($request);
    }
}
