<?php

declare(strict_types=1);

/*
 * The style panel (P1-08): a website's colours, fonts and corners on top of its theme, and
 * its header, footer and buttons (P2-08).
 */
return [
    'title' => 'Customize style',
    'customize' => 'Customize style',
    'intro' => 'Make the “:theme” theme your own with its colours, fonts and corners. Your content stays the same, and each theme keeps its own style.',
    'theme_default' => 'Theme default',

    'fields' => [
        'palette' => 'colours',
        'colors' => 'custom colours',
        'primary' => 'main colour',
        'accent' => 'accent colour',
        'font_pair' => 'fonts',
        'radius' => 'corners',
        'header' => 'header layout',
        'sticky_header' => 'sticky header',
        'sticky_header_label' => 'Keep the header at the top while visitors scroll',
        'footer' => 'footer',
        'buttons' => 'button style',
    ],

    'palettes' => [
        'title' => 'Colours',
        'intro' => 'Choose a palette made for this theme, or set your own main and accent colours.',
        'default' => 'Theme colours',
        'custom' => 'Your own colours',
        'custom_intro' => 'Buttons use the main colour. Small details use the accent colour.',
        'primary_picker' => 'Pick the main colour',
        'accent_picker' => 'Pick the accent colour',
        'hex_hint' => 'A # followed by six digits or letters from a to f, like #0f766e.',
    ],

    'contrast' => [
        'primary' => 'Text on the main colour',
        'accent' => 'Accent on the page background',
        'ratio' => ':ratio:1',
        'pass' => 'Easy to read',
        'fail_primary' => 'Too low: at least 4.5:1 is needed',
        'fail_accent' => 'Too low: at least 3:1 is needed',
        'invalid' => 'Enter a valid colour to check it',
    ],

    'fonts' => [
        'title' => 'Fonts',
        'intro' => 'Every pair supports Arabic and English.',
        'default' => 'Theme fonts',
        'pair' => 'Headings: :heading · Text: :body',
        'sample_ar' => 'خدمات احترافية بلمسة شخصية',
        'sample_en' => 'Professional services, personal touch',
    ],

    'radius' => [
        'title' => 'Corners',
        'intro' => 'How rounded buttons, cards and images are.',
        'sharp' => 'Sharp',
        'soft' => 'Soft',
        'round' => 'Round',
    ],

    'chrome' => [
        'title' => 'Header and footer',
        'intro' => 'How the top and the bottom of your website are arranged. The theme keeps its own look.',
    ],

    'header' => [
        'title' => 'Header',
        'start' => 'Name and menu',
        'centered' => 'Centred',
        'minimal' => 'Menu button only',
        'sticky_hint' => 'Visitors can reach the menu from anywhere on the page.',
    ],

    'footer' => [
        'title' => 'Footer',
        'simple' => 'Simple',
        'simple_hint' => 'Your social links and the copyright line.',
        'columns' => 'Columns',
        'columns_hint' => 'Your name, quick links, contact details and social links.',
    ],

    'buttons' => [
        'title' => 'Buttons',
        'intro' => 'The look of the buttons on your website. Solid and outline buttons use the corners above.',
        'solid' => 'Solid',
        'outline' => 'Outline',
        'pill' => 'Pill',
        'sample' => 'Button',
    ],

    'preview' => [
        'title' => 'Preview',
        'intro' => 'Shows your choices before you save them. Visitors do not see this.',
        'frame' => 'Preview of :website with the chosen style',
        'open' => 'Open full preview',
    ],

    'save' => 'Save style',
    'reset' => 'Reset to theme defaults',
    'reset_hint' => 'Clears your colours, fonts, corners, header, footer and buttons for this theme only.',

    'status' => [
        'saved' => 'Your style is saved.',
        'reset' => 'The theme’s default style is back.',
    ],

    'validation' => [
        'hex' => 'Enter the :attribute as a # followed by six digits or letters from a to f, like #0f766e.',
        'primary_contrast' => 'Text on this main colour would be hard to read (:ratio:1, and at least 4.5:1 is needed). Choose a darker or lighter colour.',
        'accent_contrast' => 'This accent colour is hard to see on the page background (:ratio:1, and at least 3:1 is needed). Choose a stronger colour.',
    ],
];
