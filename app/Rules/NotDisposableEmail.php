<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class NotDisposableEmail implements ValidationRule
{
    /**
     * Run the validation rule.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! str_contains($value, '@')) {
            return; // Let the `email` rule handle format issues.
        }

        $domain = mb_strtolower(trim(substr($value, strrpos($value, '@') + 1)));

        /** @var array<int, string> $blocked */
        $blocked = config('disposable_emails.domains', []);

        foreach ($blocked as $disposable) {
            if (mb_strtolower(trim($disposable)) === $domain) {
                $fail('Disposable or temporary email addresses are not allowed.');

                return;
            }
        }
    }
}
