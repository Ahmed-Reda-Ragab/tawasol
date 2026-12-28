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
    'tech' => [
        'name' => 'IT services and software',
        'description' => 'A full page for developers and IT providers: services, numbers, projects, client words and a quote request.',
        'sections' => [
            'hero' => [
                'eyebrow' => 'Software development and IT services',
                'title' => 'Reliable software that moves your business forward',
                'subtitle' => 'I build web apps, APIs and cloud setups for growing companies, and keep them secure and fast after launch.',
                'button_label' => 'Request a quote',
                'secondary_label' => 'See my work',
                'secondary_url' => '#portfolio',
            ],
            'features' => [
                'title' => '',
                'intro' => '',
                'items' => [
                    ['icon' => 'code', 'title' => 'Clean, tested code', 'text' => 'Readable code with automated tests, so changes stay safe as your product grows.'],
                    ['icon' => 'shield', 'title' => 'Security by default', 'text' => 'Encrypted data, regular updates and careful access rules from the first release.'],
                    ['icon' => 'bolt', 'title' => 'Fast and ready to grow', 'text' => 'Quick pages and a cloud setup that handles more users without surprises.'],
                ],
            ],
            'about' => [
                'title' => 'About me',
                'checklist' => [
                    ['text' => 'Over eight years building web and mobile products'],
                    ['text' => 'A working demo for you every week'],
                    ['text' => 'Support and maintenance after launch'],
                ],
                'button_label' => 'Discuss your project',
            ],
            'services' => [
                'title' => 'Services',
                'intro' => 'From the first prototype to a system running in production, with one person accountable for it.',
            ],
            'stats' => [
                'title' => 'Results in numbers',
                'items' => [
                    ['number' => 8, 'prefix' => '', 'suffix' => '+', 'label' => 'Years of experience'],
                    ['number' => 60, 'prefix' => '', 'suffix' => '+', 'label' => 'Projects delivered'],
                    ['number' => 99.9, 'prefix' => '', 'suffix' => '%', 'label' => 'Average uptime'],
                    ['number' => 24, 'prefix' => '', 'suffix' => '/7', 'label' => 'Monitoring and support'],
                ],
            ],
            'portfolio' => [
                'title' => 'Projects',
                'intro' => 'A few recent builds and the results they delivered.',
                'items' => [
                    ['title' => 'Clinic booking platform', 'category' => 'Web apps', 'text' => 'Online booking, reminders and a dashboard that cut missed appointments by a third.'],
                    ['title' => 'Shipment tracking API', 'category' => 'APIs', 'text' => 'Real-time tracking for parcels, used every day by three partner companies.'],
                    ['title' => 'Retail system in the cloud', 'category' => 'Cloud', 'text' => 'A store system moved to the cloud without downtime, at a lower hosting cost.'],
                ],
            ],
            'testimonials' => [
                'title' => 'What clients say',
                'items' => [
                    ['quote' => 'The new booking system paid for itself in two months. Clear updates every week and no surprises.', 'name' => 'Hana Youssef', 'role' => 'Clinic director'],
                    ['quote' => 'Our API went from fragile to dependable. Response times dropped, and our partners noticed.', 'name' => 'Karim Adel', 'role' => 'Head of operations'],
                    ['quote' => 'Professional from start to finish. The move to the cloud took one weekend, without a minute of downtime.', 'name' => 'Mona Fathy', 'role' => 'E-commerce manager'],
                ],
            ],
            'logos' => [
                'title' => 'Companies I have worked with',
                'items' => [
                    ['name' => 'Nile Health'],
                    ['name' => 'Delta Freight'],
                    ['name' => 'Cairo Retail'],
                    ['name' => 'Orbit Pay'],
                    ['name' => 'Sahel Foods'],
                ],
            ],
            'faq' => [
                'title' => 'Frequently asked questions',
                'intro' => 'Short answers to what clients ask before we start.',
                'items' => [
                    ['question' => 'Which technologies do you work with?', 'answer' => 'Mainly Laravel and PHP, JavaScript for the interface, MySQL and PostgreSQL, and hosting on the major cloud providers. I recommend what fits your project, not what is in fashion.'],
                    ['question' => 'Can you take over an existing system?', 'answer' => 'Yes. I start with a short review of the code and its security, then propose a plan to stabilise and improve it step by step.'],
                    ['question' => 'Do you offer support after launch?', 'answer' => 'Yes, through a monthly plan that covers monitoring, updates, backups and a set number of support hours.'],
                    ['question' => 'How do you price a project?', 'answer' => 'After a free first call I send a fixed quote with clear milestones. Larger products can be built in monthly stages.'],
                ],
            ],
            'cta' => [
                'title' => 'Have a system to build or improve?',
                'text' => 'Book a free 30-minute call. You will get a clear plan, a timeline and a fixed quote.',
                'button_label' => 'Book a free call',
            ],
            'contact' => [
                'title' => 'Let’s talk about your project',
                'intro' => 'Share a few details about your system, your goals and your timing, and I will reply within one working day.',
                'button_label' => 'Send request',
                'show_phone' => true,
            ],
            'social' => [
                'title' => 'Follow my work',
                'note' => 'Available for new projects and long-term support.',
            ],
        ],
    ],
];
