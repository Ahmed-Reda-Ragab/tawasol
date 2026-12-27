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

];
