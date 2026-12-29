<?php

declare(strict_types=1);

/*
 * "Report this site" (P1-21): the form visitors reach from a public website's footer,
 * and the reasons and statuses staff see in the admin area.
 */
return [

    'title' => 'Report this website',
    'intro' => 'Tell the Tawasol team what is wrong with this website. We review every report. The website:',

    'form' => [
        'reason' => 'What is the problem?',
        'choose' => 'Choose a reason',
        'details' => 'Details',
        'details_hint' => 'What did you see, and where? Required when you choose “Something else”.',
        'email' => 'Your email (optional)',
        'email_hint' => 'Only if you want us to be able to reply to you.',
        'leave_empty' => 'Leave this field empty',
        'submit' => 'Send the report',
        'privacy' => 'The owner of the website does not see your report or your email.',
    ],

    'sent' => [
        'title' => 'Thank you for your report',
        'message' => 'The Tawasol team will review it and act if the website breaks our rules.',
    ],

    'reasons' => [
        'spam' => 'Spam or unwanted advertising',
        'scam' => 'Fraud, scam or phishing',
        'impersonation' => 'Pretends to be another person or company',
        'illegal' => 'Illegal or harmful content',
        'other' => 'Something else',
    ],

    'statuses' => [
        'open' => 'Open',
        'reviewed' => 'Reviewed',
        'actioned' => 'Actioned',
    ],

];
