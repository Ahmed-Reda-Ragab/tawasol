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

    'cv' => [
        'title' => 'CV',
        'intro' => 'A PDF of your CV in each language, up to :max MB. Your websites can show a Download CV button in the hero and about sections.',
        'file' => 'CV',
        'upload' => 'Choose a PDF',
        'replace' => 'Replace with another PDF',
        'save' => 'Upload CV',
        'download' => 'Download',
        'remove' => 'Remove CV',
        'none' => 'No CV in this language yet.',
        'uploaded' => ':size · uploaded :date',
        'size' => ':size MB',
        'not_pdf' => 'Choose a PDF file.',
        'too_big' => 'The CV can be at most :max MB.',
        'storage_full' => 'Your plan\'s storage is full. Delete files you no longer use, or upgrade your plan.',
    ],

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

    'nav' => [
        'label' => 'Profile pages',
        'basics' => 'Basics',
    ],

    'period' => ':start – :end',

    'collections' => [
        'experience' => [
            'title' => 'Experience',
            'intro' => 'The roles you have held. Websites with an Experience section show them in this order.',
            'new' => 'Add a role',
            'create_title' => 'New role',
            'edit_title' => 'Edit role',
            'empty_title' => 'No experience yet',
            'empty_body' => 'Add your current or latest role first, then the ones before it.',
            'caption' => 'Your experience in the order it appears on your websites',
            'delete' => 'Delete role',
            'delete_confirm' => 'Delete “:name”? It will disappear from your websites.',
        ],
        'education' => [
            'title' => 'Education',
            'intro' => 'Your degrees and courses. Websites with an Education section show them in this order.',
            'new' => 'Add education',
            'create_title' => 'New education',
            'edit_title' => 'Edit education',
            'empty_title' => 'No education yet',
            'empty_body' => 'Add a degree, a diploma or a course you completed.',
            'caption' => 'Your education in the order it appears on your websites',
            'delete' => 'Delete education',
            'delete_confirm' => 'Delete “:name”? It will disappear from your websites.',
        ],
        'skills' => [
            'title' => 'Skills',
            'intro' => 'What you are good at. Websites with a Skills section show them in this order.',
            'new' => 'Add a skill',
            'create_title' => 'New skill',
            'edit_title' => 'Edit skill',
            'empty_title' => 'No skills yet',
            'empty_body' => 'Add the skills clients hire you for, such as tools, languages or specialties.',
            'caption' => 'Your skills in the order they appear on your websites',
            'delete' => 'Delete skill',
            'delete_confirm' => 'Delete “:name”? It will disappear from your websites.',
        ],
        'projects' => [
            'title' => 'Projects',
            'intro' => 'Work you are proud of, with images. Websites with a Projects section show them in this order.',
            'new' => 'Add a project',
            'create_title' => 'New project',
            'edit_title' => 'Edit project',
            'empty_title' => 'No projects yet',
            'empty_body' => 'Add a project with a cover image, a short summary and a link.',
            'caption' => 'Your projects in the order they appear on your websites',
            'delete' => 'Delete project',
            'delete_confirm' => 'Delete “:name” and its images? It will disappear from your websites.',
        ],
        'certifications' => [
            'title' => 'Certifications',
            'intro' => 'Certificates you have earned. Websites with a Certifications section show them in this order.',
            'new' => 'Add a certificate',
            'create_title' => 'New certificate',
            'edit_title' => 'Edit certificate',
            'empty_title' => 'No certifications yet',
            'empty_body' => 'Add a certificate with who issued it and a link to check it.',
            'caption' => 'Your certifications in the order they appear on your websites',
            'delete' => 'Delete certificate',
            'delete_confirm' => 'Delete “:name”? It will disappear from your websites.',
        ],
    ],

    'list' => [
        'item' => 'Item',
        'order' => 'Order',
        'actions' => 'Actions',
        'move_up' => 'Move :name up',
        'move_down' => 'Move :name down',
        'edit' => 'Edit',
    ],

    'form' => [
        'details' => 'Details',
        'details_intro' => 'The name is required in :language at least. Add the other language if one of your websites uses it.',
        'dates' => 'Dates',
        'save' => 'Save',
        'create' => 'Add',
        'cancel' => 'Cancel',
        'choose_month' => 'Month',
    ],

    'item_status' => [
        'created' => 'Added.',
        'updated' => 'Saved.',
        'deleted' => 'Deleted.',
        'moved' => 'Order changed.',
    ],

    'experience' => [
        'fields' => [
            'role' => 'role',
            'organization' => 'company or organization',
            'location' => 'place',
            'description' => 'what you did',
            'start_month' => 'start month',
            'start_year' => 'start year',
            'is_current' => 'I work here now',
            'end_month' => 'end month',
            'end_year' => 'end year',
        ],
        'hints' => [
            'role' => 'For example: Senior brand designer',
            'description' => 'A few lines about your work and results. Up to 2,000 characters.',
            'is_current' => 'Websites then show “Present” instead of an end date.',
        ],
        'present' => 'Present',
    ],

    'education' => [
        'fields' => [
            'degree' => 'degree or course',
            'institution' => 'university, school or academy',
            'field' => 'field of study',
            'description' => 'details',
            'start_year' => 'start year',
            'end_year' => 'end year',
        ],
        'hints' => [
            'degree' => 'For example: Bachelor of Commerce',
            'years' => 'Both are optional. Give only the end year to show the year you graduated.',
        ],
    ],

    'skills' => [
        'fields' => [
            'name' => 'skill',
            'level' => 'level',
            'group' => 'group',
        ],
        'hints' => [
            'name' => 'For example: Logo design, Excel or Tax planning',
            'level' => 'Optional. The “Bars” layout shows it as a bar.',
            'group' => 'Optional. Skills with the same group are shown together, such as “Design tools”.',
        ],
        'no_level' => 'No level',
        'level_of' => ':level of :max',
    ],

    'projects' => [
        'fields' => [
            'title' => 'project title',
            'summary' => 'summary',
            'role' => 'your role',
            'link' => 'link',
            'year' => 'year',
            'cover' => 'cover image',
            'images' => 'more images',
            'image' => 'image',
            'remove_cover' => 'Remove the cover',
        ],
        'hints' => [
            'summary' => 'What the project was and what it achieved. Up to 500 characters.',
            'link' => 'Optional. A page where visitors can see the project, starting with https://',
            'cover' => 'Shown first. JPEG, PNG or WebP, up to :max MB.',
            'images' => 'Up to :max images, shown with the project. Choose several at once.',
        ],
        'images_title' => 'Images',
        'images_intro' => 'Images are shown on your websites as resized copies; the originals stay private.',
        'current_cover' => 'Current cover',
        'current_images' => 'Current images',
        'remove_image' => 'Remove image :position',
        'image_alt' => 'Image :position of :title',
        'cover_alt' => 'Cover of :title',
    ],

    'certifications' => [
        'fields' => [
            'name' => 'certificate',
            'issuer' => 'issued by',
            'issued_month' => 'issue month',
            'issued_year' => 'issue year',
            'expiry_month' => 'expiry month',
            'expiry_year' => 'expiry year',
            'credential_url' => 'credential link',
        ],
        'hints' => [
            'name' => 'For example: Certified Public Accountant (CPA)',
            'expiry' => 'Leave the expiry empty if the certificate does not expire.',
            'credential_url' => 'Optional. A page where visitors can check the certificate.',
        ],
    ],

    'validation' => [
        'list_full' => 'This list holds at most :max items. Delete one before adding another.',
        'end_before_start' => 'The end cannot come before the start.',
        'expiry_before_issue' => 'The expiry cannot come before the issue date.',
        'too_many_images' => 'A project can have at most :max images besides its cover. Remove some first.',
    ],

    'save' => 'Save profile',

    'status' => [
        'saved' => 'Profile saved.',
        'photo_removed' => 'Profile photo removed.',
        'cv_saved' => 'CV uploaded.',
        'cv_removed' => 'CV removed.',
    ],
];
