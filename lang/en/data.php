<?php

declare(strict_types=1);

return [

    // "Your data" (P3-13): exports, deleting the account and workspace, and erasing a contact.
    'title' => 'Your data',

    'exports' => [
        'title' => 'Export contacts and leads',
        'description' => 'Download your contacts or your leads as a spreadsheet file (CSV) that Excel and Google Sheets open.',
        'contacts' => 'Download contacts',
        'leads' => 'Download leads',
        'format' => 'The file is in your dashboard language, with times in your time zone.',
        'locked' => 'Exporting contacts and leads is part of the Pro plan. Your leads stay safe and readable in your dashboard on every plan.',
    ],

    'csv' => [
        'contacts' => [
            'name' => 'Name',
            'email' => 'Email',
            'phone' => 'Phone',
            'phone_e164' => 'Phone (international)',
            'language' => 'Language',
            'stage' => 'Stage',
            'source' => 'Source',
            'website' => 'First website',
            'first_seen' => 'First contact',
            'last_activity' => 'Last activity',
            'leads' => 'Leads',
        ],
        'leads' => [
            'received' => 'Received',
            'status' => 'Status',
            'form' => 'Form',
            'name' => 'Name',
            'email' => 'Email',
            'phone' => 'Phone',
            'website' => 'Website',
            'message' => 'Message',
            'source' => 'Source',
            'status_changed' => 'Status changed',
        ],
        'stages' => [
            'lead' => 'Lead',
            'customer' => 'Customer',
        ],
        'origins' => [
            'form' => 'Website form',
        ],
    ],

];
