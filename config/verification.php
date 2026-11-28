<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Email Verification Link Expiry
    |--------------------------------------------------------------------------
    |
    | These values control how long a signed verification link remains valid
    | for each account type. Staff accounts get a longer window because the
    | admin creates the account and hands over credentials in person.
    |
    */

    'staff_link_expiry_minutes' => (int) env('STAFF_VERIFICATION_EXPIRY_MINUTES', 2880), // 48 hours

    'client_link_expiry_minutes' => (int) env('CLIENT_VERIFICATION_EXPIRY_MINUTES', 60),

    /*
    |--------------------------------------------------------------------------
    | External Validation Modes
    |--------------------------------------------------------------------------
    |
    | In production, emails are validated with `email:rfc,dns` and staff
    | passwords are checked against HaveIBeenPwned (`uncompromised()`).
    | In automated tests (phpunit.xml), these are set to offline-safe modes
    | (`email:rfc` and `false`) so tests do not require internet access.
    |
    */

    'email_validation' => env('EMAIL_VALIDATION_RULE', 'email:rfc,dns'),

    'check_uncompromised_passwords' => filter_var(env('CHECK_UNCOMPROMISED_PASSWORDS', true), FILTER_VALIDATE_BOOLEAN),

];
