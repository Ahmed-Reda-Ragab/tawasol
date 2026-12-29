<?php

declare(strict_types=1);

return [

    'account' => [
        'title' => 'Your account',
        'profile' => 'Your details',
        'profile_intro' => 'Your name, email and dashboard language. Your website\'s language is set in the website settings.',
        'email_hint' => 'If you change it, we send a confirmation link to the new address.',
        'locale' => 'Dashboard language',
        'timezone_hint' => 'Dates and times are shown in this time zone.',
        'save' => 'Save changes',
        'password' => 'Password',
        'password_intro' => 'Type your current password, then the new one twice.',
        'new_password' => 'New password',
        'change_password' => 'Change password',
    ],

    'storage' => [
        'title' => 'Storage',
        'usage' => 'Images and files',
        'intro' => 'The files you upload count towards your plan\'s storage: your website images and your profile photo.',
        'used' => ':used MB of :limit MB used',
        'used_unlimited' => ':used MB used. Your plan has no storage limit.',
        'percent' => ':percent% used',
        'warning' => 'Your storage is almost full. Delete images you no longer use, or upgrade your plan.',
        'full' => 'Your storage is full, so new uploads are refused. Delete images you no longer use, or upgrade your plan.',
        'counted' => 'Only the files you upload count. The smaller copies Tawasol makes for your website are not counted.',
    ],

    'security' => [
        'title' => 'Security',
        'two_factor' => 'Two-step verification',
        'two_factor_intro' => 'A second step when you sign in: a 6-digit code from an authenticator app on your phone.',
        'on' => 'On',
        'off' => 'Off',
        'is_off' => 'Turn it on to protect your account even if someone learns your password. You need an authenticator app such as Google Authenticator or Microsoft Authenticator.',
        'is_on' => 'When you sign in, we ask for a code from your authenticator app after your password.',
        'staff_required' => 'Tawasol staff must turn it on to open the admin area.',
        'enable' => 'Turn on',
        'setup_intro' => 'Scan this code with your authenticator app, then type the 6-digit code it shows.',
        'setup_key' => 'Or enter this key by hand:',
        'confirm' => 'Confirm and turn on',
        'cancel' => 'Cancel',
        'recovery_intro' => 'Keep these recovery codes somewhere safe. Each one signs you in once if you lose your phone. They are not shown again.',
        'regenerate' => 'Get new recovery codes',
        'disable' => 'Turn off two-step verification',
    ],

];
