<?php

declare(strict_types=1);

return [
    'title' => 'Professional profile',
    'intro' => 'This information appears on all your websites, and changes here reach them right away.',

    'basics' => 'Basics',
    'basics_intro' => 'Your name is required in :language at least. Add the other language if one of your websites uses it.',

    'fields' => [
        'name' => 'name',
        'headline' => 'headline',
        'location' => 'city or country',
        'bio' => 'about you',
        'public_email' => 'email shown to visitors',
        'public_phone' => 'phone shown to visitors',
        'photo' => 'photo',
    ],

    'hints' => [
        'headline' => 'For example: Brand identity designer',
        'location' => 'For example: Cairo, Egypt',
        'bio' => 'A few sentences about your experience and what you offer clients. Up to 2,000 characters.',
        'public_phone' => 'With the country code, like +20 100 123 4567',
    ],

    'photo' => 'Profile photo',
    'photo_intro' => 'A clear photo of your face, shown as a square. JPG, PNG or WebP up to 5 MB, at least 200 pixels.',
    'photo_upload' => 'Choose a photo',
    'photo_remove' => 'Remove photo',
    'photo_alt' => 'Photo of :name',

    'contact' => 'Public contact details',
    'contact_intro' => 'Visitors to your websites see these. Leave them empty to keep them hidden.',

    'social' => [
        'field' => 'social links',
        'title' => 'Social links',
        'intro' => 'Shown as icons on your websites. Up to 10 links, all starting with https.',
        'platform' => 'platform',
        'url' => 'link',
        'choose' => 'Choose a platform',
        'add' => 'Add a link',
        'remove' => 'Remove',
        'empty' => 'No links yet.',
        'website' => 'Personal website',
        'wrong_domain' => 'This link is not on :platform.',
    ],

    'save' => 'Save profile',

    'status' => [
        'saved' => 'Profile saved.',
        'photo_removed' => 'Profile photo removed.',
    ],
];
