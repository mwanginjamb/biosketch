<?php

declare(strict_types=1);

return [
    'adminEmail' => env('SMTP_USERNAME'),
    'supportEmail' => env('SMTP_USERNAME'),
    'senderEmail' => env('SMTP_USERNAME'),
    'senderName' => 'KEMRI BIO-SKETCH Mailer',
    'user.passwordResetTokenExpire' => 18000,
    'user.passwordMinLength' => 8,
    'signup.allowedEmailDomains' => array_values(array_filter(array_map(
        static fn(string $d) => strtolower(trim($d, " \t.")),
        explode(',', (string) env('SIGNUP_ALLOWED_EMAIL_DOMAINS', 'kemri.go.ke,kemri.org')),
    ))),
];
