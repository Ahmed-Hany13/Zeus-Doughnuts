<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\URL;

/**
 * Verification email for staff accounts with a configurable (longer) expiry.
 */
class StaffVerifyEmail extends VerifyEmail
{
    /**
     * Get the verification URL for the given notifiable.
     */
    protected function verificationUrl(mixed $notifiable): string
    {
        $expiryMinutes = (int) Config::get('verification.staff_link_expiry_minutes', 2880);

        return URL::temporarySignedRoute(
            'verification.verify',
            Carbon::now()->addMinutes($expiryMinutes),
            [
                'id' => $notifiable->getKey(),
                'hash' => sha1($notifiable->getEmailForVerification()),
            ]
        );
    }
}
