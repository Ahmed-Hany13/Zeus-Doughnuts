<?php

namespace App\Http\Requests;

use App\Support\PasswordPolicy;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

class StaffChangePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->must_change_password ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'current_password' => ['required', 'current_password'],
            'password' => [
                'required',
                'string',
                PasswordPolicy::staffRule(),
                'confirmed',
            ],
        ];
    }

    /**
     * Configure the validator instance — reject reuse of the temporary password.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            $newPassword = (string) $this->input('password');
            $currentPassword = (string) $this->input('current_password');

            if ($newPassword !== '' && $currentPassword !== '' && $newPassword === $currentPassword) {
                $v->errors()->add('password', 'The new password must be different from the current temporary password.');
            }
        });
    }

    /**
     * Ensure password fields are never flashed back.
     *
     * @return array<int, string>
     */
    public function dontFlash(): array
    {
        return ['current_password', 'password', 'password_confirmation'];
    }
}
