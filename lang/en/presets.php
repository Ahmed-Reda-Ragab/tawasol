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
            'process' => [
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
    'doctor' => [
        'name' => 'Doctor or clinic',
        'description' => 'For doctors and clinics: your services, address, opening hours and appointment requests, with health details kept private.',
        'sections' => [
            'hero' => [
                'eyebrow' => 'Medical clinic',
                'button_label' => 'Contact the clinic',
                'secondary_label' => 'Book an appointment',
                'secondary_url' => '#appointment',
            ],
            'about' => [
                'title' => 'About the doctor',
                'checklist' => [
                    ['text' => 'Time to listen and explain at every visit'],
                    ['text' => 'Your information kept private'],
                    ['text' => 'Every appointment confirmed before your visit'],
                ],
                'button_label' => 'Book an appointment',
                'button_url' => '#appointment',
            ],
            'services' => [
                'title' => 'Services',
                'intro' => 'The consultations and services offered at the clinic.',
                'show_prices' => false,
            ],
            'appointment' => [
                'title' => 'Book an appointment',
                'intro' => 'Choose a day and a time that suit you, and we will contact you to confirm. This form is not for emergencies: in an emergency, call your local emergency number or go to the nearest emergency department.',
                'button_label' => 'Request an appointment',
                'success_message' => 'Thank you. We will contact you soon to confirm your appointment.',
                'notes_hint' => 'Please do not include symptoms or other medical details. The doctor will ask about them at your visit.',
            ],
            'locations' => [
                'title' => 'Clinic address and opening hours',
            ],
            'faq' => [
                'title' => 'Frequently asked questions',
                'intro' => 'What patients often ask before their first visit.',
                'items' => [
                    ['question' => 'How do I book an appointment?', 'answer' => 'Send a request with the day and the time that suit you. We will contact you to confirm the appointment or to suggest another time.'],
                    ['question' => 'What should I bring to my first visit?', 'answer' => 'Your ID, any previous reports or test results, and a list of the medicines you take.'],
                    ['question' => 'Can I change or cancel my appointment?', 'answer' => 'Yes. Please let us know as early as you can, by phone or message, so we can offer the time to another patient.'],
                    ['question' => 'What should I do in an emergency?', 'answer' => 'Do not use this website. Call your local emergency number or go to the nearest emergency department.'],
                ],
            ],
            'contact' => [
                'title' => 'Contact the clinic',
                'intro' => 'For general questions only. Please do not send medical details through this form.',
                'button_label' => 'Send message',
                'show_phone' => true,
            ],
            'social' => [
                'title' => 'Follow the clinic',
                'note' => 'Clinic news and opening hours.',
            ],
        ],
    ],
    'lawyer' => [
        'name' => 'Lawyer or law firm',
        'description' => 'For lawyers and law firms: your practice areas, how you work, office hours and consultation appointments.',
        'sections' => [
            'hero' => [
                'eyebrow' => 'Law office',
                'button_label' => 'Contact the office',
                'secondary_label' => 'Book a consultation',
                'secondary_url' => '#appointment',
            ],
            'about' => [
                'title' => 'About the office',
                'checklist' => [
                    ['text' => 'A clear explanation of your legal options'],
                    ['text' => 'Strict confidentiality for every client'],
                    ['text' => 'Regular updates on your matter'],
                ],
                'button_label' => 'Book a consultation',
                'button_url' => '#appointment',
            ],
            'services' => [
                'title' => 'Practice areas',
                'intro' => 'The legal matters we advise on and handle for individuals and companies.',
                'show_prices' => false,
            ],
            'process' => [
                'title' => 'How we work',
                'intro' => 'From the first consultation to the follow-up of your matter.',
                'items' => [
                    ['icon' => 'chat', 'title' => 'A first consultation', 'text' => 'You explain your situation and we listen, in confidence.'],
                    ['icon' => 'search', 'title' => 'Review of the documents', 'text' => 'We study your documents and the facts that matter.'],
                    ['icon' => 'light-bulb', 'title' => 'Your options', 'text' => 'We explain the possible routes, with their steps, costs and timelines.'],
                    ['icon' => 'briefcase', 'title' => 'Follow-up', 'text' => 'We handle the agreed steps and keep you informed at each stage.'],
                ],
            ],
            'faq' => [
                'title' => 'Frequently asked questions',
                'intro' => 'What clients usually ask before a first consultation.',
                'items' => [
                    ['question' => 'Is what I tell you confidential?', 'answer' => 'Yes. Everything you share with us is covered by professional confidentiality.'],
                    ['question' => 'What should I bring to the consultation?', 'answer' => 'Any contracts, letters, notices or court papers related to your matter, and a short summary of the dates.'],
                    ['question' => 'Can you tell me in advance how my case will end?', 'answer' => 'No lawyer can promise an outcome. After reviewing the documents, we explain your options and the likely steps honestly.'],
                ],
            ],
            'appointment' => [
                'title' => 'Book a consultation',
                'intro' => 'Choose a day and a time that suit you, and the office will contact you to confirm the appointment.',
                'button_label' => 'Request a consultation',
                'success_message' => 'Thank you. The office will contact you soon to confirm your consultation.',
                'notes_hint' => 'A short summary of the subject, without confidential details.',
            ],
            'locations' => [
                'title' => 'Office address and hours',
            ],
            'contact' => [
                'title' => 'Contact the office',
                'intro' => 'For general questions. Please keep the details of your matter for the consultation.',
                'button_label' => 'Send message',
                'show_phone' => true,
            ],
            'social' => [
                'title' => 'Follow the office',
            ],
        ],
    ],
    'accountant' => [
        'name' => 'Accountant or accounting firm',
        'description' => 'For accountants and accounting firms: your services, how you work, office hours and meeting requests.',
        'sections' => [
            'hero' => [
                'eyebrow' => 'Accounting and tax services',
                'button_label' => 'Contact us',
                'secondary_label' => 'Book a meeting',
                'secondary_url' => '#appointment',
            ],
            'about' => [
                'title' => 'About us',
                'checklist' => [
                    ['text' => 'Accurate, organised books all year round'],
                    ['text' => 'Reminders before tax and filing deadlines'],
                    ['text' => 'Confidential handling of your financial data'],
                ],
                'button_label' => 'Book a meeting',
                'button_url' => '#appointment',
            ],
            'services' => [
                'title' => 'Our services',
                'intro' => 'Accounting, tax and advisory services for individuals, freelancers and companies.',
                'show_prices' => false,
            ],
            'features' => [
                'title' => 'How we support you',
                'intro' => 'A steady, organised way of working that keeps your finances clear.',
                'items' => [
                    ['icon' => 'calendar', 'title' => 'On top of the deadlines', 'text' => 'We track the filing and payment dates that apply to you and remind you in time.'],
                    ['icon' => 'chart', 'title' => 'Clear reports', 'text' => 'Regular reports in plain language, so you know where your business stands.'],
                    ['icon' => 'lock', 'title' => 'Confidential', 'text' => 'Your financial data is handled with care and shared with no one without your consent.'],
                ],
            ],
            'process' => [
                'title' => 'How we start',
                'intro' => 'Three simple steps to put your accounts in order.',
                'items' => [
                    ['icon' => 'chat', 'title' => 'A first meeting', 'text' => 'We learn about your activity and what you need.'],
                    ['icon' => 'search', 'title' => 'Review', 'text' => 'We review your current books and documents.'],
                    ['icon' => 'check-circle', 'title' => 'A clear plan', 'text' => 'You receive the agreed services, the schedule and the fees in writing.'],
                ],
            ],
            'faq' => [
                'title' => 'Frequently asked questions',
                'intro' => 'What clients usually ask before we start.',
                'items' => [
                    ['question' => 'Do you work with small businesses and freelancers?', 'answer' => 'Yes. We work with individuals, freelancers and companies of every size.'],
                    ['question' => 'Which documents do you need to start?', 'answer' => 'Your commercial and tax registration, recent invoices and bank statements, and your previous returns, if any.'],
                    ['question' => 'Can we work together online?', 'answer' => 'Yes. Documents can be shared electronically, and meetings can be held online or at the office.'],
                ],
            ],
            'appointment' => [
                'title' => 'Book a meeting',
                'intro' => 'Choose a day and a time that suit you, and we will contact you to confirm the meeting.',
                'button_label' => 'Request a meeting',
                'success_message' => 'Thank you. We will contact you soon to confirm the meeting.',
                'notes_hint' => 'The subject of the meeting, for example bookkeeping or a tax return.',
            ],
            'locations' => [
                'title' => 'Office address and hours',
            ],
            'contact' => [
                'title' => 'Contact us',
                'intro' => 'A question about our services? Write to us and we will reply within one working day.',
                'button_label' => 'Send message',
                'show_phone' => true,
            ],
            'social' => [
                'title' => 'Follow us',
            ],
        ],
    ],
    'designer' => [
        'name' => 'Graphic designer',
        'description' => 'Your work first, then your services and case studies, with a logo request form that already asks the right questions.',
        'sections' => [
            'hero' => [
                'eyebrow' => 'Brand and graphic design',
                'title' => 'A brand your customers remember',
                'subtitle' => 'I design logos, brand identities and print that say who you are and stay easy to use every day.',
                'button_label' => 'Request a design',
                'secondary_label' => 'See my work',
                'secondary_url' => '#portfolio',
            ],
            'portfolio' => [
                'title' => 'Selected work',
                'intro' => 'Samples that show my style. Replace them with your own work.',
                'items' => [
                    ['title' => 'Brand identity for a family bakery', 'category' => 'Branding', 'text' => 'Logo, colours and packaging in the spirit of the old bakery.'],
                    ['title' => 'Packaging for natural skincare', 'category' => 'Packaging', 'text' => 'Simple packs that are easy to tell apart on the shelf.'],
                    ['title' => 'Social media designs for a clothes shop', 'category' => 'Social media', 'text' => 'One set of templates the shop’s team edits on its own.'],
                ],
            ],
            'services' => [
                'title' => 'What I design',
                'intro' => 'Pick a service to start with, and we agree on the details before the work begins.',
            ],
            'projects' => [
                'title' => 'Case studies',
                'intro' => 'How each project went from the problem to the result.',
            ],
            'process' => [
                'title' => 'How we work together',
                'intro' => 'Clear steps from your request to the final files.',
                'items' => [
                    ['icon' => 'chat', 'title' => 'Your business', 'text' => 'You answer a few short questions about your business and taste.'],
                    ['icon' => 'light-bulb', 'title' => 'First ideas', 'text' => 'I show you ideas, and you choose a direction.'],
                    ['icon' => 'search', 'title' => 'Changes', 'text' => 'We refine your choice until it feels like you.'],
                    ['icon' => 'check-circle', 'title' => 'Delivery', 'text' => 'You receive files for print and screens.'],
                ],
            ],
            'service_request' => [
                'title' => 'Tell me about your project',
                'intro' => 'A few short questions that help me send you a clear offer.',
                'button_label' => 'Send my request',
            ],
            'contact' => [
                'title' => 'Have a question?',
                'intro' => 'Write to me directly, and I will reply as soon as I can.',
                'button_label' => 'Send message',
            ],
        ],
    ],
    'photographer' => [
        'name' => 'Photographer',
        'description' => 'A photo gallery, work by category and your services, with a photo session form that already asks the right questions.',
        'sections' => [
            'hero' => [
                'eyebrow' => 'Photography',
                'title' => 'Photos that keep the moment as it was',
                'subtitle' => 'Portraits, families, events and products, in the studio or at your place.',
                'button_label' => 'Book a session',
                'secondary_label' => 'See the photos',
                'secondary_url' => '#portfolio',
            ],
            'gallery' => [
                'title' => 'From recent sessions',
                'intro' => 'Press any photo to see it in full.',
            ],
            'portfolio' => [
                'title' => 'What I photograph',
                'intro' => 'Samples of what I do. Replace them with your own sessions.',
                'items' => [
                    ['title' => 'Family session in the park', 'category' => 'Family', 'text' => 'Natural photos in late afternoon light.'],
                    ['title' => 'A full wedding day', 'category' => 'Events', 'text' => 'From getting ready to the last dance.'],
                    ['title' => 'Products for an online shop', 'category' => 'Products', 'text' => 'One background, and light that shows the details.'],
                ],
            ],
            'services' => [
                'title' => 'Photo sessions',
                'intro' => 'Each session lists what it includes. We agree on the place and the time.',
            ],
            'service_request' => [
                'title' => 'Request a photo session',
                'intro' => 'Tell me the kind of session, the date and the place, and I will reply with a price and a free slot.',
                'button_label' => 'Send my request',
            ],
            'faq' => [
                'title' => 'Before your session',
                'items' => [
                    ['question' => 'When will I receive the photos?', 'answer' => 'We agree on a delivery date before the session. It depends on the kind of session and the number of photos.'],
                    ['question' => 'What should I wear?', 'answer' => 'Calm colours without large print. I send you tips before the session.'],
                    ['question' => 'Can I change the date?', 'answer' => 'Yes. Tell me early, and we choose another date.'],
                ],
            ],
            'contact' => [
                'title' => 'Get in touch',
                'intro' => 'Write to me with any question about sessions or dates.',
                'button_label' => 'Send message',
            ],
        ],
    ],
    'video_editor' => [
        'name' => 'Video editor',
        'description' => 'Your work, your services and how you work, with a video editing form that already asks the right questions.',
        'sections' => [
            'hero' => [
                'eyebrow' => 'Video editing',
                'title' => 'Videos people watch to the end',
                'subtitle' => 'Editing for reels, adverts, YouTube channels and events, with the right pace, sound and colour.',
                'button_label' => 'Request an edit',
                'secondary_label' => 'See my work',
                'secondary_url' => '#portfolio',
            ],
            'portfolio' => [
                'title' => 'Selected work',
                'intro' => 'Samples that show my style. Replace them with your own, and link to each video.',
                'items' => [
                    ['title' => 'A series of reels for a restaurant', 'category' => 'Short videos', 'text' => 'Short, fast clips with words on screen.'],
                    ['title' => 'Advert for a delivery app', 'category' => 'Adverts', 'text' => 'One advert, sized for every platform.'],
                    ['title' => 'Episodes for a learning channel', 'category' => 'YouTube', 'text' => 'Editing, titles and one opening for every episode.'],
                ],
            ],
            'services' => [
                'title' => 'Editing services',
                'intro' => 'From raw footage to a file that is ready to publish.',
            ],
            'process' => [
                'title' => 'How we work together',
                'intro' => 'Four steps from raw footage to publishing.',
                'items' => [
                    ['icon' => 'chat', 'title' => 'The idea', 'text' => 'We agree on the goal, length, platform and style.'],
                    ['icon' => 'search', 'title' => 'The footage', 'text' => 'I choose the best shots and put them in order.'],
                    ['icon' => 'light-bulb', 'title' => 'First version', 'text' => 'You watch it and send me your notes.'],
                    ['icon' => 'check-circle', 'title' => 'Delivery', 'text' => 'Files sized for each platform.'],
                ],
            ],
            'service_request' => [
                'title' => 'Request a video edit',
                'intro' => 'Tell me the kind of video, its length and where you will publish it, and I will send you a clear offer.',
                'button_label' => 'Send my request',
            ],
            'faq' => [
                'title' => 'Common questions',
                'items' => [
                    ['question' => 'How do I send the footage?', 'answer' => 'With a link from a storage service such as Google Drive, once we agree.'],
                    ['question' => 'Can I ask for changes?', 'answer' => 'Yes. We agree on the number of rounds before the work begins.'],
                    ['question' => 'Do you add subtitles and music?', 'answer' => 'Yes, with music licensed for publishing.'],
                ],
            ],
            'contact' => [
                'title' => 'Have a question?',
                'intro' => 'Write to me directly, and I will reply as soon as I can.',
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
