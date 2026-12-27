<?php

declare(strict_types=1);

/*
 * Strings of the local UI kit page (/ui-kit). Developers only, never shown to customers.
 */

return [

    'title' => 'UI kit',
    'intro' => 'Every shared component on one page, in the current language. Switch the language at the top to check right-to-left and left-to-right. This page only exists on local machines.',
    'contents' => 'On this page',

    'flash' => [
        'success' => 'Changes saved. This is a success message.',
        'error' => 'Something went wrong. This is an error message.',
    ],

    'sections' => [
        'colors' => [
            'title' => 'Colors',
            'description' => 'The brand scale. Use 600 for primary actions and 50 for quiet backgrounds.',
        ],
        'typography' => [
            'title' => 'Typography',
            'description' => 'IBM Plex Sans Arabic, self-hosted, for Arabic and Latin text.',
        ],
        'buttons' => [
            'title' => 'Buttons',
            'description' => 'Four variants in two sizes. With an href a button renders as a link.',
        ],
        'badges' => [
            'title' => 'Badges',
            'description' => 'Short statuses. Pick the color by meaning, not by looks.',
        ],
        'forms' => [
            'title' => 'Form fields',
            'description' => 'Label, hint and error are linked to the field for screen readers. Email, link and phone fields stay left-to-right in Arabic.',
        ],
        'locale_fields' => [
            'title' => 'Fields per language',
            'description' => 'Translatable fields get one tab per website language. The English tab has an error, so it opens first and is marked.',
        ],
        'tabs' => [
            'title' => 'Tabs',
            'description' => 'Move between tabs with the arrow keys, Home and End.',
        ],
        'cards' => [
            'title' => 'Cards',
            'description' => 'A card groups related content, with optional actions and a footer.',
        ],
        'table' => [
            'title' => 'Table and pagination',
            'description' => 'Sample leads. The table scrolls sideways on small screens.',
        ],
        'empty_state' => [
            'title' => 'Empty state',
            'description' => 'Shown when a list has nothing yet, with the next step to take.',
        ],
        'modal' => [
            'title' => 'Dialog',
            'description' => 'Closes with Escape or a click outside, and returns focus to the button that opened it.',
        ],
        'icons' => [
            'title' => 'Icons',
            'description' => 'Outline icons. The start and end chevrons flip in right-to-left.',
        ],
        'formatting' => [
            'title' => 'Numbers and dates',
            'description' => 'Western digits in both languages. Dates in Cairo time.',
        ],
    ],

    'typography' => [
        'heading' => 'Your professional website, ready in minutes',
        'subheading' => 'Leads from your website in one inbox',
        'body' => 'Build a page for your services, share its link, and reply to every request on time. Visitors reach you by form or WhatsApp.',
        'small' => 'Small text for hints and secondary details.',
    ],

    'variants' => [
        'primary' => 'Primary',
        'secondary' => 'Secondary',
        'danger' => 'Danger',
        'ghost' => 'Ghost',
    ],

    'buttons' => [
        'small' => 'Small',
        'with_icon' => 'New website',
        'link' => 'Link to the home page',
        'disabled' => 'Disabled',
    ],

    'status' => [
        'draft' => 'Draft',
        'new' => 'New',
        'contacted' => 'Contacted',
        'pending' => 'Under review',
        'won' => 'Won',
        'lost' => 'Lost',
        'published' => 'Published',
    ],

    'fields' => [
        'service' => 'Service',
        'headline' => 'Headline',
        'bio' => 'About you',
        'choose' => 'Choose a service',
    ],

    'hints' => [
        'email' => 'New leads are sent to this address.',
        'password' => 'At least 8 characters.',
        'bio' => 'Shown on your website.',
    ],

    'services' => [
        'consultation' => 'Consultation',
        'website' => 'Website design',
        'accounts' => 'Accounts review',
    ],

    'single_language' => 'A website in one language shows its fields without tabs:',

    'tab_names' => [
        'general' => 'General',
        'seo' => 'Search engines',
        'theme' => 'Theme',
    ],

    'tab_panels' => [
        'general' => 'Name, address and contact details.',
        'seo' => 'The title and description that appear in Google results.',
        'theme' => 'Colors and fonts of your website.',
    ],

    'card' => [
        'title' => 'Website',
        'description' => 'A card with a header, actions and a footer.',
        'body' => 'Cards keep related settings together so each screen stays easy to scan.',
        'save' => 'Save',
        'cancel' => 'Cancel',
    ],

    'table' => [
        'caption' => 'Latest leads (sample data)',
        'name' => 'Name',
        'service' => 'Service',
        'status' => 'Status',
        'value' => 'Value',
        'received' => 'Received',
    ],

    'empty' => [
        'title' => 'No leads yet',
        'description' => 'When a visitor sends the form on your website, the lead appears here.',
        'action' => 'Share your website',
    ],

    'modal' => [
        'open' => 'Delete website',
        'title' => 'Delete this website?',
        'body' => 'This is a sample dialog. Nothing will be deleted.',
        'cancel' => 'Cancel',
        'confirm' => 'Delete',
    ],

    'formatting' => [
        'number' => 'Number',
        'money' => 'Amount',
        'date' => 'Date',
        'date_time' => 'Date and time',
        'relative' => 'Relative time',
    ],

];
