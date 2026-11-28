<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EmailVerificationStatusController extends Controller
{
    /**
     * Return the authenticated user's email verification status and server-computed redirect path.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user->hasVerifiedEmail()) {
            return response()->json([
                'verified' => false,
                'redirect' => null,
            ])->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        }

        if ($user->isClient()) {
            $request->session()->flash('success', 'Email verified. Welcome!');
        }

        return response()->json([
            'verified' => true,
            'redirect' => $user->postVerificationUrl(),
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }
}
