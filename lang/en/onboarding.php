<?php

declare(strict_types=1);

/*
 * The onboarding wizard (P2-12): from the website languages to the share kit.
 */
return [
    'title' => 'Set up your website',
    'progress' => 'Step :number of :count',
    'steps_label' => 'Setup steps',
    'step_done' => 'done',
    'step_current' => 'current step',
    'back' => 'Back',
    'continue' => 'Continue',
    'skip' => 'Skip for now',
    'skip_hint' => 'Your answers are kept, and you can continue from the dashboard at any time.',

    'steps' => [
        'language' => [
            'label' => 'Language',
            'title' => 'Which languages will your website use?',
            'intro' => 'Choose one language or both. Your website opens in the first one, and visitors can switch to the second.',
        ],
        'preset' => [
            'label' => 'Profession',
            'title' => 'What describes your work best?',
            'intro' => 'Pick a starting point. It decides your website\'s first sections and sample text; you can add, hide or reorder sections later.',
        ],
        'profile' => [
            'label' => 'About you',
            'title' => 'Introduce yourself',
            'intro' => 'Your name and headline open your website, and your services appear on it. They are saved to your profile and your services list, so you can edit them there later.',
            'shared' => 'All your websites share your profile and services: another website you create later uses them as they are, and a change to them shows on every website.',
        ],
        'theme' => [
            'label' => 'Theme',
            'title' => 'Choose a look',
            'intro' => 'Every theme works with every section, so you can switch later without losing anything.',
            'submit' => 'Build my website',
            'submit_again' => 'Apply this theme',
        ],
        'preview' => [
            'label' => 'Preview',
            'title' => 'Your website is ready',
            'intro' => 'This is your website with sample text in place. Look it over now; you can change any section later in the editor.',
            'frame' => 'Preview of your website',
            'open' => 'Open the full preview',
            'open_in' => 'Preview (:language)',
        ],
        'publish' => [
            'label' => 'Publish',
            'title' => 'Put your website online',
            'intro' => 'Choose your website\'s address, then publish it. You can keep editing afterwards and publish again whenever you like.',
            'submit' => 'Publish my website',
            'live' => 'Your website is online. Continue to share it.',
        ],
        'share' => [
            'label' => 'Share',
            'title' => 'Share your website',
            'intro' => 'Send your link to clients and friends, and print the QR code on your business card.',
            'submit' => 'Finish',
        ],
    ],

    'languages' => [
        'ar' => 'Visitors read your website in Arabic.',
        'en' => 'Visitors read your website in English.',
        'ar_en' => 'Your website opens in Arabic, with an English version.',
        'en_ar' => 'Your website opens in English, with an Arabic version.',
    ],

    'fields' => [
        'name' => 'your name',
        'headline' => 'headline',
        'services' => 'Your services',
        'service' => 'Service :number',
        'service_in' => 'service name (:language)',
    ],

    'hints' => [
        'name' => 'As clients should see it, for example your full name or your business name.',
        'headline' => 'One line about what you do, for example "Brand designer for small businesses".',
        'second_language' => 'Optional. Fill it in so the second language of your website shows it too.',
        'services' => 'Up to three services you offer, named in a few words. You can add prices and details on the services page later.',
    ],

    'theme' => [
        'suggested' => 'Suggested',
        'colors' => 'Colours of the :theme theme',
    ],

    'dashboard' => [
        'title' => 'Your website is a few minutes away',
        'description' => 'Answer a few short questions and get a website ready to publish and share.',
        'start' => 'Start',
        'continue_title' => 'Continue setting up your website',
        'continue_description' => 'You are at step :number of :count: :step.',
        'continue' => 'Continue',
    ],

    'status' => [
        'skipped' => 'You can continue setting up your website from the dashboard at any time.',
        'finished' => 'Your website is online. Share it, and keep improving it whenever you like.',
        'has_website' => 'You already have a website. You can manage it here.',
    ],
];
