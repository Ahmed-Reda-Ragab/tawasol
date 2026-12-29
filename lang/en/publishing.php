<?php

declare(strict_types=1);

/*
 * Publishing a website (P1-09): the dashboard's publish controls, the pre-publish
 * checks and the website address.
 */
return [
    'title' => 'Publishing',
    'intro' => 'Visitors see the version you publish. Your edits stay in the draft until you publish again.',

    'fields' => [
        'slug' => 'website address',
    ],

    'hints' => [
        'slug' => '3 to 40 lowercase English letters, digits and hyphens. Visitors type it to reach your website.',
        'slug_live' => 'Your website is online: a new address replaces the old one at once, and links to the old one stop working.',
    ],

    'address' => [
        'title' => 'Name and address',
        'save' => 'Save',
    ],

    'state' => [
        'live' => 'Online at',
        'not_live' => 'Not online yet. Publish to put it online.',
        'unpublished' => 'Offline. Publish again to put it back online.',
        'suspended' => 'Tawasol has suspended this website. Contact support to restore it.',
        'version' => 'Version :number, published :date',
        'changes' => 'Changes not published',
        'changes_hint' => 'You edited the website since you last published. Update the site to show the changes.',
        'up_to_date' => 'Up to date',
    ],

    'actions' => [
        'publish' => 'Publish',
        'update' => 'Update site',
        'unpublish' => 'Unpublish',
        'copy' => 'Copy address',
        'copied' => 'Copied',
        'open' => 'Open website',
        'view_problems' => 'See what to fix',
    ],

    'unpublish_confirm' => 'Take “:name” offline? Visitors see a “not published” page. Everything is kept, and you can publish again at any time.',
    'cancel' => 'Cancel',

    'checks' => [
        'title' => 'Before publishing',
        'all_good' => 'Everything is ready to publish.',
        'blocking' => 'Fix these to publish',
        'warnings' => 'Worth a look',
        'slug' => 'Choose a website address: 3 to 40 lowercase English letters, digits and hyphens, and not a reserved word.',
        'email_unverified' => 'Confirm your email address first. We sent you a link when you signed up.',
        'no_sections' => 'Show at least one section on your page.',
        'no_heading' => 'Add a title: show the hero section, or give a section a title.',
        'incomplete_section' => '“:section”: fill in “:field” in :language.',
        'missing_translation' => '“:section”: “:field” is not written in :language yet. Write it, or turn that language off for the website.',
        'unknown_section' => '“:section” cannot be shown on the website. Delete it or change its layout.',
        'broken_link' => 'A link in “:section” goes to :link, which is not on your page.',
        'no_contact' => 'Visitors have no way to reach you: add a contact section, or a public email or phone to your profile.',
        'provisional_address' => 'Your website has a temporary address (:address). Choose one that is easy to remember.',
    ],

    'status' => [
        'published' => 'Your website is online at :address.',
        'updated' => 'Your website is updated (version :version).',
        'unpublished' => 'Your website is offline.',
        'blocked' => '{1} One problem stops publishing. Fix it and try again.|[2,*] :count problems stop publishing. Fix them and try again.',
        'suspended' => 'This website is suspended and cannot be published.',
        'limit_reached' => 'Your plan\'s limit of published websites is reached. Unpublish another website or upgrade to put this one online.',
    ],

    'validation' => [
        'slug_format' => 'Use 3 to 40 lowercase English letters, digits and single hyphens, starting and ending with a letter or digit.',
        'slug_reserved' => 'This address is reserved. Choose another one.',
        'slug_taken' => 'Another website already uses this address.',
    ],
];
