<?php

namespace App\Http\Requests\Admin;

use App\Rules\NotDisposableEmail;
use App\Support\PasswordPolicy;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('email')) {
            $this->merge([
                'email' => mb_strtolower(trim((string) $this->input('email'))),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required', 'string', 'max:255', config('verification.email_validation', 'email:rfc,dns'),
                new NotDisposableEmail,
                Rule::unique('users', 'email'),
            ],
            'phone' => ['nullable', 'string', 'min:7', 'max:30', 'regex:/^[\d\+\s\-\(\)]+$/'],
            'password' => ['required', 'string', PasswordPolicy::staffRule(), 'confirmed'],
        ];
    }

    /**
     * Ensure password fields are never flashed back.
     *
     * @return array<int, string>
     */
    public function dontFlash(): array
    {
        return ['password', 'password_confirmation'];
    }
}
