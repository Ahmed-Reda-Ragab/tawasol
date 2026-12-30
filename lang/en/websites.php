<?php

declare(strict_types=1);

return [
    'title' => 'Websites',
    'intro' => 'Your professional websites. Each one shows your profile and services, and updates when you change them.',
    'new' => 'New website',
    'create_title' => 'New website',

    'fields' => [
        'name' => 'website name',
        'languages' => 'website language',
        'preset' => 'starting point',
    ],

    'hints' => [
        'name' => 'Only for finding it in your dashboard; visitors do not see it.',
        'languages' => 'The website opens in the first language. You can write its content in one language or two.',
    ],

    'languages' => [
        'ar' => 'Arabic only',
        'en' => 'English only',
        'ar_en' => 'Arabic and English (Arabic first)',
        'en_ar' => 'English and Arabic (English first)',
    ],

    'status' => [
        'draft' => 'Draft',
        'published' => 'Published',
        'unpublished' => 'Unpublished',
        'suspended' => 'Suspended',
    ],

    'pages' => [
        'home' => 'Home',
    ],

    'list' => [
        'caption' => 'Your websites',
        'website' => 'Website',
        'languages' => 'Languages',
        'status' => 'Status',
        'created' => 'Created',
        'open' => 'Open',
    ],

    'empty' => [
        'title' => 'No websites yet',
        'body' => 'Create your first website in a minute: pick its language and we build it from your profile and services.',
    ],

    'remaining' => '{0} You have reached your plan\'s website limit.|{1} You can create 1 more website on your plan.|[2,*] You can create :count more websites on your plan.',
    'limit_reached' => 'You have reached your plan\'s website limit. Delete a website or upgrade your plan to create a new one.',

    'switcher' => [
        'label' => 'Website',
        'list' => 'Your websites',
        'create' => 'Create another website',
        'create_first' => 'Create your website',
        'upgrade' => 'More websites on a higher plan',
    ],

    'create' => [
        'preset_intro' => 'Your website starts with ready sections and copy that you can change later.',
        'sections' => 'Sections: :list',
        'theme' => 'Theme: :theme',
        'separator' => ', ',
        'submit' => 'Create website',
    ],

    'show' => [
        'details' => 'Website details',
        'address' => 'Address',
        'address_pending' => 'You choose your website address when you publish.',
        'theme' => 'Theme',
        'change_theme' => 'Change theme',
        'languages' => 'Languages',
        'preset' => 'Started from',
        'preview' => 'Preview',
        'edit' => 'Edit content',
        'edit_sections' => 'Edit sections',
        'preview_in' => 'Preview in :language',
        'sections' => 'Home page sections',
        'sections_intro' => 'Visitors see these sections in this order. Change, reorder, hide or add sections in the editor.',
        'hidden' => 'Hidden',
        'rename' => 'Rename',
        'save' => 'Save name',
        'danger' => 'Delete website',
        'danger_intro' => 'The website disappears from your dashboard. Your profile and services stay as they are.',
    ],

    'themes_page' => [
        'title' => 'Themes',
        'intro' => 'Choose how your website looks. Your content stays the same in every theme, and you can switch at any time.',
        'current' => 'Current theme',
        'preview' => 'Preview with your content',
        'apply' => 'Use this theme',
        'frame' => 'Small preview of the :theme theme',
        'premium' => 'Premium',
        'locked' => 'Part of a higher plan',
        'locked_error' => 'This theme is part of a higher plan. Upgrade to use it.',
    ],

    'delete' => 'Delete website',
    'delete_confirm' => 'Delete “:name”? Your profile and services stay as they are.',
    'cancel' => 'Cancel',

    'preview' => [
        'banner' => 'Draft preview. Visitors do not see this.',
        'back' => 'Back to website',
        'trying' => 'Trying the “:theme” theme on your content. Visitors do not see this.',
        'back_to_themes' => 'Back to themes',
        'language' => 'Preview language',
    ],

    'header_action' => [
        'title' => 'Header button',
        'description' => 'The main button at the top of your website: where should it take visitors first?',
        'field' => 'The button leads to',
        'choices' => [
            'contact' => 'The contact form',
            'service_request' => 'The service request form',
            'consultation' => 'The consultation form',
            'whatsapp' => 'A WhatsApp chat',
            'book_appointment' => 'The appointment request form',
        ],
        'missing' => ':choice (not on your page yet)',
        'hint' => 'Without that section on your page, the button leads to the contact form; without a contact form, there is no button.',
        'save' => 'Save the button',
    ],

    'appointments' => [
        'title' => 'Appointment requests',
        'description' => 'Let visitors request an appointment from your website. You confirm each request yourself.',
        'enabled' => 'Take appointment requests',
        'enabled_hint' => 'Adds a “Book appointment” section and header button. Days when your locations are closed cannot be picked.',
        'sensitive' => 'This website handles health information',
        'sensitive_hint' => 'Email and Telegram alerts then show only the visitor’s name and the requested time. The details stay in your dashboard.',
        'save' => 'Save appointment settings',
        'not_in_plan' => 'Your plan does not include appointment requests.',
    ],
    'auto_reply' => [
        'title' => 'Auto-reply',
        'description' => 'An email to visitors who leave their email address in a form, saying you received their message. In their language, never for spam, at most once a day per visitor. Changes apply at once.',
        'on' => 'On',
        'off' => 'Off',
        'enabled' => 'Send the auto-reply',
        'enabled_hint' => 'Only visitors who give an email address receive it.',
        'text_in' => 'Text (:language)',
        'text_hint' => 'Plain text: links and formatting are shown as typed. Line breaks are kept.',
        'default_text' => 'Thank you for getting in touch. We received your message and will reply as soon as we can.',
        'save' => 'Save the auto-reply',
        'saved' => 'The auto-reply is saved.',
        'mail' => [
            'subject' => 'We received your message: :website',
            'heading' => 'Thank you for your message',
            'footer' => 'This is an automatic reply from :website.',
        ],
    ],

    'languages_settings' => [
        'title' => 'Website languages',
        'description' => 'Choose which languages visitors can read your website in, and the one it opens in.',
        'field' => 'Languages',
        'hint' => 'Turning a language off hides it from visitors but keeps its text. Turning a language on starts its missing text from the section defaults; translate it before you publish.',
        'save' => 'Save the languages',
    ],

    'status_messages' => [
        'created' => 'Your website is ready. This is its preview, built from your profile and services.',
        'renamed' => 'The new name is saved.',
        'deleted' => '“:name” is deleted.',
        'theme_applied' => 'Your website now uses the “:theme” theme.',
        'header_action_saved' => 'The header button is saved. Publish your website to show it to visitors.',
        'appointments_added' => 'Appointment requests are on, and a “Book appointment” section is on your page. Publish your website to show it to visitors.',
        'appointments_saved' => 'Appointment settings saved. Publish your website to show the change to visitors.',
        'appointments_off' => 'Appointment requests are off. New requests are refused from now on; publish your website to remove the section.',
        'languages_saved' => 'The website languages are saved. Publish your website to show the change to visitors.',
    ],

    'suspended_banner' => [
        'reason' => 'Reason: :reason',
        'contact' => 'To ask about it or appeal, write to :email.',
        'message' => 'Tawasol has suspended your website “:name”. Visitors see an “unavailable” page, and it cannot be published until the suspension is lifted.',
        'action' => 'View website',
    ],
];
