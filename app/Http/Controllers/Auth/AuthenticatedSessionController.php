<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Auth\Concerns\HandlesIntendedRedirects;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    use HandlesIntendedRedirects;

    /**
     * Display the login view.
     */
    public function create(Request $request): View
    {
        $this->storeIntendedUrl($request);

        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        $this->sanitizeIntendedUrl($request, $request->user());

        $fallback = $request->user()?->isCashier()
            ? route('admin.orders.index', absolute: false)
            : route('dashboard', absolute: false);

        return redirect()->intended($fallback)->with('success', 'Welcome back! You have been logged in successfully.');
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/')->with('success', 'You have been logged out successfully.');
    }
}
