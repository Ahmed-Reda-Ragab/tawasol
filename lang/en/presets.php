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
    'consultant' => [
        'name' => 'Consultant website',
        'description' => 'For advisers and coaches: your expertise, how you work, what clients say and a consultation request.',
        'sections' => [
            'hero' => [
                'eyebrow' => 'Independent consultant',
                'button_label' => 'Get in touch',
                'secondary_label' => 'Request a consultation',
                'secondary_url' => '#consultation',
            ],
            'about' => [
                'title' => 'About me',
                'checklist' => [
                    ['text' => 'Practical advice built on years of hands-on work'],
                    ['text' => 'Clear recommendations you can act on straight away'],
                    ['text' => 'Independent, confidential and on your side'],
                ],
                'button_label' => 'Request a consultation',
                'button_url' => '#consultation',
            ],
            'services' => [
                'title' => 'How I can help',
                'intro' => 'Focused services for businesses and individuals who want clear decisions and measurable results.',
            ],
            'features' => [
                'title' => 'How we work together',
                'intro' => 'A simple process, from the first conversation to the results.',
                'items' => [
                    ['icon' => 'chat', 'title' => 'A first conversation', 'text' => 'We talk through your situation and your goals in a short call, free of charge.'],
                    ['icon' => 'search', 'title' => 'Analysis', 'text' => 'I study the facts and the figures, and identify what matters most.'],
                    ['icon' => 'light-bulb', 'title' => 'A clear plan', 'text' => 'You receive practical recommendations, with priorities and a timeline.'],
                    ['icon' => 'chart', 'title' => 'Follow-up', 'text' => 'We review the progress together and adjust the plan when needed.'],
                ],
            ],
            'testimonials' => [
                'title' => 'What clients say',
                'items' => [
                    ['quote' => 'The advice was clear and practical. Within three months our costs were down and the team knew its priorities.', 'name' => 'Ahmed Samir', 'role' => 'Managing director'],
                    ['quote' => 'Every session ended with concrete next steps. For the first time I had a plan I could actually follow.', 'name' => 'Rania Fouad', 'role' => 'Business owner'],
                    ['quote' => 'Honest, well prepared and easy to work with. I recommend these consultations without hesitation.', 'name' => 'Youssef Nabil', 'role' => 'Operations manager'],
                ],
            ],
            'faq' => [
                'title' => 'Frequently asked questions',
                'intro' => 'What clients usually ask before they book a consultation.',
                'items' => [
                    ['question' => 'How does a consultation work?', 'answer' => 'We meet online or in person for about an hour. You explain your situation, and you leave with clear recommendations and next steps.'],
                    ['question' => 'Is what I share kept confidential?', 'answer' => 'Yes. Everything you share stays between us and is used only to advise you.'],
                    ['question' => 'Can we work together over a longer period?', 'answer' => 'Yes. After the first consultation I can propose a monthly plan with regular sessions and follow-up.'],
                ],
            ],
            'consultation' => [
                'title' => 'Request a consultation',
                'intro' => 'Choose a topic and a time that suits you, and I will contact you to confirm the appointment.',
                'button_label' => 'Request a consultation',
                'success_message' => 'Thank you. I will contact you soon to confirm your consultation.',
            ],
            'contact' => [
                'title' => 'Get in touch',
                'intro' => 'A question before you book? Write to me and I will reply within one working day.',
                'button_label' => 'Send message',
                'show_phone' => true,
            ],
        ],
    ],
    'portfolio' => [
        'name' => 'Portfolio website',
        'description' => 'For designers, photographers and creators: your best work first, then who you are and how to reach you.',
        'sections' => [
            'hero' => [
                'eyebrow' => 'Design and creative work',
                'button_label' => 'Start a project',
                'secondary_label' => 'See my work',
                'secondary_url' => '#portfolio',
            ],
            'portfolio' => [
                'title' => 'Selected work',
                'intro' => 'A few recent projects. Each one started with a clear brief and ended with a happy client.',
                'items' => [
                    ['title' => 'Brand identity for a family bakery', 'category' => 'Branding', 'text' => 'Logo, colours and packaging, from the first sketch to the sign above the shop.'],
                    ['title' => 'Website for an architecture studio', 'category' => 'Web design', 'text' => 'A calm, image-led website that brought the studio its first enquiries from abroad.'],
                    ['title' => 'Product photos for an online store', 'category' => 'Photography', 'text' => 'Sixty products photographed in one week, in one consistent style across the catalogue.'],
                ],
            ],
            'about' => [
                'title' => 'About me',
                'checklist' => [
                    ['text' => 'A clear brief and an agreed timeline before we start'],
                    ['text' => 'Two rounds of revisions included'],
                    ['text' => 'Final files ready for print and screen'],
                ],
                'button_label' => 'Work with me',
            ],
            'testimonials' => [
                'title' => 'Kind words from clients',
                'items' => [
                    ['quote' => 'The new identity captured exactly who we are. Customers started mentioning it in the first week.', 'name' => 'Salma Hany', 'role' => 'Bakery owner'],
                    ['quote' => 'Thoughtful, fast and a pleasure to work with. Every detail of the website was considered.', 'name' => 'Tarek Mansour', 'role' => 'Architect'],
                    ['quote' => 'The photos made our products look their best, and our online sales show it.', 'name' => 'Dina Ashraf', 'role' => 'Store manager'],
                ],
            ],
            'contact' => [
                'title' => 'Have a project in mind?',
                'intro' => 'Tell me about your project, your timing and your budget, and I will reply within one working day.',
                'button_label' => 'Send your request',
            ],
        ],
    ],
    'cv' => [
        'name' => 'CV / Resume',
        'description' => 'Your experience, education, skills, projects and certifications, read live from your profile.',
        'sections' => [
            'hero' => [
                'eyebrow' => 'Open to new opportunities',
                'button_label' => 'Contact me',
                'secondary_label' => '',
                'secondary_url' => '',
            ],
            'about' => [
                'title' => 'About me',
                'checklist' => [],
                'button_label' => '',
            ],
            'experience' => [
                'title' => 'Experience',
                'intro' => 'The roles I have held and what I achieved in each of them.',
            ],
            'education' => [
                'title' => 'Education',
            ],
            'skills' => [
                'title' => 'Skills',
            ],
            'projects' => [
                'title' => 'Projects',
                'intro' => 'A selection of work I am proud of.',
            ],
            'certifications' => [
                'title' => 'Certifications',
            ],
            'contact' => [
                'title' => 'Get in touch',
                'intro' => 'For job opportunities or collaborations, send me a message and I will reply soon.',
                'button_label' => 'Send message',
            ],
        ],
    ],
    'blank' => [
        'name' => 'Blank website',
        'description' => 'Only an opening section and a contact form. You add the other sections yourself.',
        'sections' => [
            'hero' => [
                'eyebrow' => '',
                'secondary_label' => '',
                'secondary_url' => '',
            ],
            'contact' => [
                'title' => 'Get in touch',
                'intro' => 'Write to me and I will reply as soon as I can.',
            ],
        ],
    ],
];
