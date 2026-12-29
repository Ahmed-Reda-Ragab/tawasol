<?php

declare(strict_types=1);

return [

    'greeting' => 'Welcome, :name',
    'workspace' => 'You are in the :workspace workspace',

    // The getting-started checklist (P3-12); each step is done when the data says so.
    'checklist' => [
        'title' => 'Get started',
        'description' => 'Four steps to start receiving clients through your website.',
        'progress' => ':done of :count steps done',
        'done' => 'done',
        'to_do' => 'to do',
        'steps' => [
            'publish' => [
                'title' => 'Publish your website',
                'hint' => 'Put your website online so clients can find you.',
            ],
            'share' => [
                'title' => 'Share your website',
                'hint' => 'Send the address or the QR code to your clients and contacts.',
            ],
            'telegram' => [
                'title' => 'Connect Telegram',
                'hint' => 'Get every new lead on your phone the moment it arrives.',
            ],
            'services' => [
                'title' => 'Add your services',
                'hint' => 'List what you offer, so visitors can ask for it.',
            ],
        ],
    ],

    'stats' => [
        'title' => 'This week',
        'new_leads' => 'New leads',
        'visits' => 'Visits this week',
        'leads' => 'Leads this week',
    ],

    'new_leads' => [
        'title' => 'New leads',
        'all' => 'All leads',
        'no_form' => 'Lead',
        'empty' => 'No new leads. Leads from your website forms show here until you reply to them.',
    ],

    'follow_ups' => [
        'title' => 'Follow-ups due',
        'empty' => 'No follow-ups due. When you set a date to get back to a lead, it shows here on that day.',
        'count' => 'Due: :count',
        'today' => 'Today',
        'overdue' => 'Overdue since :time',
    ],

    'websites' => [
        'title' => 'Your websites this week',
        'description' => 'Visits and leads over the last 7 days, today included.',
        'empty' => 'You have no website yet. Create one to start receiving visits and leads.',
        'create' => 'Create your website',
        'chart' => 'Visits per day this week',
        'chart_summary' => ':visits visits from :visitors visitors this week.',
        'day' => 'Visits: :visits',
    ],

];
