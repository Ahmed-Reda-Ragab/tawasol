<?php

declare(strict_types=1);

return [

    // Shared by every email (resources/views/vendor/notifications, vendor/mail).
    'greeting' => 'Hello,',
    'greeting_error' => 'Sorry,',
    'salutation' => 'Regards,',
    'button_fallback' => 'If the ":action" button does not work, copy this link into your browser:',
    'rights' => 'All rights reserved.',

    'reset' => [
        'subject' => 'Reset your password',
        'intro' => 'We received a request to reset the password for your account.',
        'action' => 'Choose a new password',
        'expires' => 'This link works for :count minutes.',
        'ignore' => 'If you did not ask for this, ignore this email and your password stays the same.',
    ],

    'verify' => [
        'subject' => 'Confirm your email address',
        'intro' => 'Welcome to Tawasol. Press the button to confirm your email address.',
        'action' => 'Confirm email address',
        'expires' => 'This link works for :count minutes.',
        'ignore' => 'If you did not create an account, ignore this email.',
    ],

    'security' => [
        'if_you' => 'If you made this change, there is nothing else to do.',
        'if_not' => 'If you did not, reset your password now and turn on two-step verification in your account settings.',
        'action' => 'Reset my password',
        'password_changed' => [
            'subject' => 'Your password was changed',
            'intro' => 'The password of your Tawasol account was just changed.',
        ],
        'password_reset' => [
            'subject' => 'Your password was reset',
            'intro' => 'The password of your Tawasol account was just reset with a link sent to this address.',
        ],
        'email_changed' => [
            'subject' => 'Your sign-in email was changed',
            'intro' => 'Your Tawasol account now signs in with :email instead of this address.',
        ],
        'two_factor_enabled' => [
            'subject' => 'Two-step verification is on',
            'intro' => 'Two-step verification was just turned on for your Tawasol account.',
        ],
        'two_factor_disabled' => [
            'subject' => 'Two-step verification is off',
            'intro' => 'Two-step verification was just turned off for your Tawasol account.',
        ],
    ],

    // To staff, when a queued job has run out of tries (FailedJobAlert).
    'failed_job' => [
        'subject' => 'A job failed in :app',
        'body' => "A background job failed after all its tries.\n\nJob: :job\nQueue: :queue\nKind of error: :error\nTime: :time\n\nFor the details: php artisan queue:failed\nYou will not get another message about this job for an hour.",
    ],

];
