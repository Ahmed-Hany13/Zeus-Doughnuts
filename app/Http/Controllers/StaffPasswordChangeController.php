<?php

namespace App\Http\Controllers;

use App\Http\Requests\StaffChangePasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class StaffPasswordChangeController extends Controller
{
    /**
     * Show the forced password-change form.
     */
    public function show(Request $request): RedirectResponse|View
    {
        if (! $request->user()?->must_change_password) {
            return redirect()->to($request->user()->panelUrl());
        }

        return view('auth.staff-change-password');
    }

    /**
     * Process the forced password change.
     */
    public function update(StaffChangePasswordRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $user->password = Hash::make((string) $validated['password']);
        $user->must_change_password = false;
        $user->setRememberToken(Str::random(60));
        $user->save();

        // Invalidate other sessions
        Auth::logoutOtherDevices((string) $validated['password']);

        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->where('id', '!=', $request->session()->getId())
                ->delete();
        }

        $request->session()->regenerate();

        return redirect()->to($user->panelUrl())
            ->with('success', 'Password changed successfully. Welcome!');
    }
}
