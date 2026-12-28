<?php

declare(strict_types=1);

return [
    'types' => [
        'hero' => 'Hero',
        'about' => 'About',
        'services' => 'Services',
        'contact' => 'Contact',
        'social' => 'Social links & footer',
        'features' => 'Features',
        'stats' => 'Stats',
        'cta' => 'Call to action',
        'faq' => 'FAQ',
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
        'eyebrow' => 'small line above the title',
        'secondary_label' => 'second button text',
        'secondary_url' => 'second button link',
        'button_url' => 'button link',
        'checklist' => 'checklist',
        'point' => 'point',
        'features' => 'features',
        'icon' => 'icon',
        'description' => 'description',
        'stats' => 'numbers',
        'number' => 'number',
        'prefix' => 'before the number',
        'suffix' => 'after the number',
        'label' => 'label',
        'questions' => 'questions',
        'question' => 'question',
        'answer' => 'answer',
    ],

    'hints' => [
        'hero_title' => 'Leave empty to show your name from your profile.',
        'hero_subtitle' => 'Leave empty to show your headline.',
        'about_body' => 'Leave empty to show the bio from your profile.',
        'eyebrow' => 'A few words above the title, such as your field or when you are available.',
        'link' => 'A web address, an email (mailto…), a phone number (tel…) or a section of this page, such as #contact.',
        'hero_image' => 'Shown by the “Text beside an image” and “Full-width image” layouts.',
        'about_image' => 'Shown by the “Text and image” layout.',
        'optional_image' => 'Optional. Shown beside the text.',
        'checklist' => 'Short points shown under the text, each with a check mark.',
        'prefix' => 'For example $ or +.',
        'suffix' => 'For example +, % or /5.',
    ],

    'defaults' => [
        'hero' => [
            'button_label' => 'Get in touch',
            'eyebrow' => 'Let’s work together',
            'secondary_label' => 'See my services',
        ],
        'about' => [
            'title' => 'About me',
            'checklist' => [
                'A clear plan and timeline before we start',
                'Regular updates at every stage',
                'Support after delivery',
            ],
            'button_label' => 'Start a project with me',
        ],
        'services' => ['title' => 'My services'],
        'contact' => [
            'title' => 'Get in touch',
            'intro' => 'Tell me what you need and I will get back to you soon.',
            'button_label' => 'Send',
            'success_message' => 'Thank you, I have your message and will reply soon.',
        ],
        'social' => ['title' => 'Follow me'],
        'features' => [
            'title' => 'Why work with me',
            'intro' => 'A simple way of working that keeps your project clear and on schedule.',
            'items' => [
                ['title' => 'On-time delivery', 'text' => 'Clear milestones and delivery on the agreed date, without surprises.'],
                ['title' => 'Clear communication', 'text' => 'You always know where your project stands and what comes next.'],
                ['title' => 'Quality you can rely on', 'text' => 'Careful work, reviewed and tested before it reaches you.'],
            ],
        ],
        'stats' => [
            'title' => 'In numbers',
            'items' => [
                ['prefix' => '', 'suffix' => '+', 'label' => 'Years of experience'],
                ['prefix' => '', 'suffix' => '+', 'label' => 'Projects delivered'],
                ['prefix' => '', 'suffix' => '%', 'label' => 'Client satisfaction'],
                ['prefix' => '', 'suffix' => '/5', 'label' => 'Average rating'],
            ],
        ],
        'cta' => [
            'title' => 'Ready to start your project?',
            'text' => 'Tell me what you need, and I will reply within one working day with the next steps.',
            'button_label' => 'Let’s talk',
        ],
        'faq' => [
            'title' => 'Frequently asked questions',
            'intro' => 'Answers to the questions clients ask most often.',
            'items' => [
                ['question' => 'How do we start working together?', 'answer' => 'Send me a message through the contact form with a short description of your project. I will reply with the next steps and a first estimate.'],
                ['question' => 'How long does a project take?', 'answer' => 'It depends on the size of the work. Most projects take two to six weeks, and you get a clear timeline before we start.'],
                ['question' => 'How do payments work?', 'answer' => 'Usually half at the start and half on delivery. Larger projects can be paid in stages.'],
            ],
        ],
    ],

    'rich_text_hint' => 'You can use paragraphs, small headings, lists and links. Any other formatting is removed.',
    'image_coming' => 'Image upload arrives with the website editor.',
    'add_item' => 'Add an item',
    'remove_item' => 'Remove item',
    'item_field' => ':field in item :position',
];
