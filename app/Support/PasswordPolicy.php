<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Validation\Rules\Password;

final class PasswordPolicy
{
    /**
     * Return the password validation rule for the given user.
     * Staff (admins & cashiers) require min 12 chars + mixed case + numbers + uncompromised();
     * clients use Password::defaults().
     */
    public static function ruleFor(?User $user): Password
    {
        if ($user?->isStaff()) {
            return self::staffRule();
        }

        return Password::defaults();
    }

    /**
     * Password complexity rule for all staff accounts (admins and cashiers).
     */
    public static function staffRule(): Password
    {
        $rule = Password::min(12)
            ->letters()
            ->numbers()
            ->mixedCase();

        if (config('verification.check_uncompromised_passwords', true)) {
            $rule->uncompromised();
        }

        return $rule;
    }
}
