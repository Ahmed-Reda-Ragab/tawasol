<?php

declare(strict_types=1);

return [
    'types' => [
        'hero' => 'Hero',
        'about' => 'About',
        'services' => 'Services',
        'contact' => 'Contact',
        'social' => 'Social links & footer',
        'gallery' => 'Gallery',
        'portfolio' => 'Portfolio',
        'testimonials' => 'Testimonials',
        'logos' => 'Logos',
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
        'photos' => 'photos',
        'projects' => 'projects',
        'project_title' => 'project title',
        'category' => 'category',
        'project_text' => 'description',
        'link' => 'link',
        'testimonials' => 'testimonials',
        'quote' => 'quote',
        'person_name' => 'name',
        'person_role' => 'role or company',
        'photo' => 'photo',
        'logos' => 'logos',
        'logo' => 'logo',
        'company_name' => 'company name',
        'website_link' => 'website link',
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
        'gallery' => [
            'title' => 'Gallery',
            'intro' => 'A closer look at recent work and the moments behind it.',
        ],
        'portfolio' => [
            'title' => 'Selected work',
            'intro' => 'A few recent projects and the results they delivered.',
            'items' => [
                ['title' => 'Brand identity for a specialty café', 'category' => 'Branding', 'text' => 'Logo, colour palette and packaging for a new café, from the first sketch to opening day.'],
                ['title' => 'Online store redesign', 'category' => 'Web design', 'text' => 'A clearer catalogue and a shorter checkout that lifted online orders within three months.'],
                ['title' => 'Annual report for a charity', 'category' => 'Print', 'text' => 'Forty pages of figures turned into charts and stories that donors read to the end.'],
            ],
        ],
        'testimonials' => [
            'title' => 'What clients say',
            'items' => [
                ['quote' => 'Clear communication from the first day and a result beyond what we asked for. We will certainly work together again.', 'name' => 'Nour Hassan', 'role' => 'Founder, Bloom Café'],
                ['quote' => 'Every deadline was met and every round of feedback was handled with care. I recommend this work without hesitation.', 'name' => 'Omar Khaled', 'role' => 'Marketing manager'],
                ['quote' => 'Professional, patient and creative. Our customers noticed the difference from the first week.', 'name' => 'Laila Mahmoud', 'role' => 'Store owner'],
            ],
        ],
        'logos' => [
            'title' => 'Clients I have worked with',
            'names' => ['Bloom Café', 'Harbor Labs', 'Cedar Studio', 'Oasis Travel', 'Sunrise Foods'],
        ],
    ],

    'rich_text_hint' => 'You can use paragraphs, small headings, lists and links. Any other formatting is removed.',
    'image_coming' => 'Image upload arrives with the website editor.',
    'add_item' => 'Add an item',
    'remove_item' => 'Remove item',
    'item_field' => ':field in item :position',
];
