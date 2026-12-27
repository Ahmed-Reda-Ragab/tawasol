<?php

declare(strict_types=1);

/*
 * Preset names and the demo copy new websites start with, in the website's language.
 * Keys under "sections" override the section type's defaults.
 */
return [
    'freelancer' => [
        'name' => 'Freelancer website',
        'description' => 'One page that shows who you are, your services and how to reach you.',
        'sections' => [
            'hero' => [
                'button_label' => 'Request a quote',
            ],
            'about' => [
                'title' => 'About me',
            ],
            'services' => [
                'title' => 'My services',
                'intro' => 'Services shaped around your project, from first idea to delivery.',
            ],
            'contact' => [
                'title' => 'Have a project in mind?',
                'intro' => 'Tell me about your project, budget and timing, and I will reply within one working day.',
                'button_label' => 'Send your request',
            ],
            'social' => [
                'title' => 'Follow my work',
                'note' => 'Available for new projects.',
            ],
        ],
    ],
];
