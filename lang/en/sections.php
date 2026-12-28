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
        'success_message' => 'message after sending',
        'show_email' => 'show email',
        'show_phone' => 'show phone',
        'note' => 'closing line',
        'image' => 'image',
        'caption' => 'caption',
        'alt' => 'image description',
    ],

    'hints' => [
        'hero_title' => 'Leave empty to show your name from your profile.',
        'hero_subtitle' => 'Leave empty to show your headline.',
        'about_body' => 'Leave empty to show the bio from your profile.',
    ],

    'defaults' => [
        'hero' => ['button_label' => 'Get in touch'],
        'about' => ['title' => 'About me'],
        'services' => ['title' => 'My services'],
        'contact' => [
            'title' => 'Get in touch',
            'intro' => 'Tell me what you need and I will get back to you soon.',
            'button_label' => 'Send',
            'success_message' => 'Thank you, I have your message and will reply soon.',
        ],
        'social' => ['title' => 'Follow me'],
    ],

    'rich_text_hint' => 'You can use paragraphs, small headings, lists and links. Any other formatting is removed.',
    'image_coming' => 'Image upload arrives with the website editor.',
    'add_item' => 'Add an item',
    'remove_item' => 'Remove item',
    'item_field' => ':field in item :position',
];
