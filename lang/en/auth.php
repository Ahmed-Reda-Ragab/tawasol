<?php

declare(strict_types=1);

return [

    'failed' => 'These credentials do not match our records.',
    'password' => 'The provided password is incorrect.',
    'throttle' => 'Too many login attempts. Please try again in :seconds seconds.',

    'logout' => 'Sign out',
    'password_hint' => 'At least 8 characters.',

    'login' => [
        'title' => 'Sign in to your account',
        'submit' => 'Sign in',
        'remember' => 'Keep me signed in on this device',
        'forgot' => 'Forgot your password?',
        'no_account' => 'New to Tawasol?',
        'register_link' => 'Create an account',
    ],

    'register' => [
        'title' => 'Create your account',
        'intro' => 'Your website and your leads in one place. Free to start.',
        'submit' => 'Create account',
        'have_account' => 'Already have an account?',
        'login_link' => 'Sign in',
    ],

    'forgot' => [
        'title' => 'Reset your password',
        'intro' => 'Enter the email you signed up with and we will send you a link to choose a new password.',
        'submit' => 'Send reset link',
        'back' => 'Back to sign in',
    ],

    'reset' => [
        'title' => 'Choose a new password',
        'submit' => 'Save new password',
    ],

    'verify' => [
        'title' => 'Check your email',
        'intro' => 'We sent a verification link to :email. Open it to confirm your address.',
        'resend' => 'Send the link again',
        'banner' => 'Confirm your email address to publish your website.',
        'banner_action' => 'Resend link',
        'later' => 'Later, take me to my dashboard',
    ],

    'confirm_password' => [
        'title' => 'Confirm your password',
        'intro' => 'This is a protected area. Enter your password to continue.',
        'submit' => 'Confirm',
    ],

    'two_factor' => [
        'title' => 'Two-step verification',
        'intro' => 'Enter the 6-digit code from your authenticator app.',
        'recovery_intro' => 'Enter one of your recovery codes.',
        'code' => 'Authentication code',
        'recovery_code' => 'Recovery code',
        'use_recovery' => 'Use a recovery code instead',
        'use_code' => 'Use an authentication code instead',
        'submit' => 'Verify',
    ],

    // Fortify reports these as session('status') keys; the flash partial shows the text.
    'status' => [
        'verification-link-sent' => 'A new verification link was sent to your email.',
        'email-verified' => 'Your email address is confirmed.',
        'profile-information-updated' => 'Your account settings were saved.',
        'password-updated' => 'Your password was changed.',
        'two-factor-authentication-enabled' => 'Scan the QR code, then enter a code to finish turning on two-step verification.',
        'two-factor-authentication-confirmed' => 'Two-step verification is on.',
        'two-factor-authentication-disabled' => 'Two-step verification is off.',
        'recovery-codes-generated' => 'New recovery codes were generated. The old ones no longer work.',
    ],

];
