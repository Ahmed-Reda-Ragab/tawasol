<?php

declare(strict_types=1);

/*
 * The website's SEO settings page (P1-24).
 */
return [
    'title' => 'Search and sharing',
    'intro' => 'How your website appears in search results and when its link is shared. We filled these in from your profile; change them as you like. They reach your website when you publish.',
    'open' => 'Search and sharing',
    'edit' => 'Edit title, description and image',

    'fields' => [
        'title' => 'Site title',
        'description' => 'Description',
        'image' => 'Sharing image',
        'index' => 'Let search engines show my website',
    ],

    'hints' => [
        'title' => 'Shown as the link in search results and in the browser tab. Leave it empty to use your name and headline.',
        'description' => 'Shown under the link in search results. Leave it empty to use your headline.',
        'image' => 'Shown when someone shares your website on WhatsApp, Facebook or LinkedIn.',
        'index' => 'Turn this off while your website is not ready to be found. Visitors with the link can still open it.',
        'no_images' => 'Upload images in the editor to choose one here.',
    ],

    'counter' => ':count / :max',
    'profile_photo' => 'My profile photo',
    'no_photo' => 'No image',
    'preview' => [
        'title' => 'Search result preview',
        'note' => 'An approximation: search engines decide the final look.',
    ],

    'save' => 'Save',
    'saved' => 'Search and sharing settings saved. Publish your website to apply them.',
];
