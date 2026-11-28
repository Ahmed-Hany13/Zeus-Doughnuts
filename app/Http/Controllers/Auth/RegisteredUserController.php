<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Auth\Concerns\HandlesIntendedRedirects;
use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterUserRequest;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    use HandlesIntendedRedirects;

    /**
     * Display the registration view.
     */
    public function create(Request $request): View
    {
        $this->storeIntendedUrl($request);

        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(RegisterUserRequest $request): RedirectResponse
    {
        if (! session()->has('url.intended')) {
            $previous = session()->get('_previous.url') ?: $request->headers->get('referer');
            if ($previous && $this->isSafeIntendedUrl($previous, $request)) {
                session()->put('url.intended', $previous);
            }
        }

        $user = User::create([
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'phone' => $request->validated('phone'),
            'password' => Hash::make($request->validated('password')),
        ]);

        $user->role = 'client';
        $user->is_active = true;
        $user->save();

        try {
            event(new Registered($user));
        } catch (\Throwable $e) {
            Log::error('Failed to send client verification email during registration.', [
                'user_id' => $user->id,
                'exception' => $e->getMessage(),
            ]);
        }

        Auth::login($user);

        $this->sanitizeIntendedUrl($request);

        return redirect()->intended(route('dashboard', absolute: false))->with('success', 'Welcome! Your account has been created successfully.');
    }
}
