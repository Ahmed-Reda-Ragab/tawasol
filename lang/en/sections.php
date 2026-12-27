<?php

declare(strict_types=1);

return [
    'types' => [
        'hero' => 'Hero',
        'about' => 'About',
        'services' => 'Services',
        'contact' => 'Contact',
        'social' => 'Social links & footer',
    ],

    'fields' => [
        'title' => 'title',
        'subtitle' => 'subtitle',
        'button_label' => 'button text',
        'show_photo' => 'show profile photo',
        'body' => 'text',
        'intro' => 'introduction',
        'show_prices' => 'show prices',
        'limit' => 'number of services',
        'success_message' => 'message after sending',
        'show_email' => 'show email',
        'show_phone' => 'show phone',
        'note' => 'closing line',
    ],

    'hints' => [
        'hero_title' => 'Leave empty to show your name from your profile.',
        'hero_subtitle' => 'Leave empty to show your headline.',
        'about_body' => 'Leave empty to show the bio from your profile.',
    ],

    'limits' => [
        '3' => '3 services',
        '6' => '6 services',
        '12' => '12 services',
    ],

    'rich_text_hint' => 'You can use paragraphs, small headings, lists and links. Any other formatting is removed.',
    'image_coming' => 'Image upload arrives with the website editor.',
    'add_item' => 'Add an item',
    'remove_item' => 'Remove item',
];
