<?php

declare(strict_types=1);

/*
 * The website's SEO settings page (P1-24, P2-09).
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
        'favicon' => 'Site icon',
        'verification' => 'Google Search Console code',
    ],

    'hints' => [
        'title' => 'Shown as the link in search results and in the browser tab. Leave it empty to use your name and headline.',
        'description' => 'Shown under the link in search results. Leave it empty to use your headline.',
        'image' => 'Shown when someone shares your website on WhatsApp, Facebook or LinkedIn.',
        'index' => 'Turn this off while your website is not ready to be found. Visitors with the link can still open it.',
        'no_images' => 'Upload images in the editor to choose one here.',
        'favicon' => 'The small image in the browser tab and on a phone\'s home screen. A square image works best; we crop it to fit.',
        'verification' => 'To prove the website is yours in Google Search Console, choose the “HTML tag” method and paste the tag or its code here.',
    ],

    'site' => [
        'title' => 'Icon and search tools',
        'description' => 'These apply to the website in every language.',
    ],

    'warnings' => [
        'title_long' => 'Search results usually show about :max characters; the rest may be cut.',
        'description_long' => 'Search results usually show about :max characters; the rest may be cut.',
    ],

    'validation' => [
        'verification' => 'The :attribute may contain only English letters, digits, “-” and “_”. Paste the code from the content of the tag Google gave you.',
    ],

    'counter' => ':count / :max',
    'profile_photo' => 'My profile photo',
    'no_photo' => 'No image',
    'no_favicon' => 'No icon',
    'preview' => [
        'title' => 'Search result preview',
        'note' => 'An approximation: search engines decide the final look.',
        'social' => 'Shared link preview',
        'social_note' => 'How a link to the website may look on WhatsApp, Facebook or LinkedIn.',
    ],

    'save' => 'Save',
    'saved' => 'Search and sharing settings saved. Publish your website to apply them.',
];
