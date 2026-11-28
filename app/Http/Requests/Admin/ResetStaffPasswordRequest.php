<?php

namespace App\Http\Requests\Admin;

use App\Support\PasswordPolicy;
use Illuminate\Foundation\Http\FormRequest;

class ResetStaffPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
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
