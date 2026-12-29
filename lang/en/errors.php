<?php

declare(strict_types=1);

return [

    'code' => 'Error :code',
    'back' => 'Go back',
    'home' => 'Go to the home page',
    'help' => 'Visit the help center',
    'retry' => 'Try again',

    '403' => [
        'title' => 'You can’t open this page',
        'message' => 'Your account doesn’t have access to this page. If you think it should, check that you’re signed in with the right account.',
    ],

    '404' => [
        'title' => 'Page not found',
        'message' => 'This page doesn’t exist or has moved. Check the address, or start again from the home page.',
    ],

    '410' => [
        'title' => 'This page is gone',
        'message' => 'This page was removed and is no longer available.',
    ],

    '419' => [
        'title' => 'The page expired',
        'message' => 'For your security, the form expired because the page was open for a long time. Go back, reload the page and send it again.',
        'action' => 'Back to the page',
    ],

    '429' => [
        'title' => 'Too many attempts',
        'message' => 'You sent a lot of requests in a short time. Wait a minute, then try again.',
    ],

    '500' => [
        'title' => 'Something went wrong',
        'message' => 'An error happened on our side and your request wasn’t completed. Please try again in a few minutes.',
    ],

    '503' => [
        'title' => 'Back in a few minutes',
        'message' => 'Tawasol is down for a short maintenance. Please try again in a few minutes.',
    ],

];
