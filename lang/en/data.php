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

    'workspace_export' => [
        'title' => 'Export your whole workspace',
        'description' => 'Get a copy of everything in this workspace: your profile, services, websites with their sections, contacts, leads and the answers to your forms, as JSON files in a zip.',
        'action' => 'Email me the export',
        'note' => 'We prepare the file in the background and email you a download link. The link works for :hours hours, only for you, signed in to this workspace.',
        'requested' => 'We are preparing your export. We will email the download link to :email in a few minutes.',
    ],

    'mail' => [
        'export' => [
            'subject' => 'Your workspace export is ready',
            'heading' => 'Your export is ready',
            'intro' => 'The export of “:workspace” is ready: a zip file with your profile, services, websites, contacts, leads and form answers as JSON files.',
            'expires' => 'The link works until :time, only for you, signed in to the workspace.',
            'care' => 'The file holds the personal data of the people who wrote to you. Keep it somewhere safe and delete it when you no longer need it.',
            'action' => 'Download the export',
        ],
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
