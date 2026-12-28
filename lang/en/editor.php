<?php

declare(strict_types=1);

return [
    'title' => 'Edit content',
    'back' => 'Back to website',
    'themes' => 'Themes',
    'open_preview' => 'Open preview',
    'section_name' => ':type: :title',

    'panels' => [
        'label' => 'Editor panels',
        'sections' => 'Sections',
        'form' => 'Edit',
        'preview' => 'Preview',
    ],

    'list' => [
        'title' => 'Sections',
        'intro' => 'Visitors see the sections in this order.',
        'empty' => 'This page has no sections yet.',
        'hidden' => 'Hidden',
        'selected' => 'Being edited',
        'position' => 'Section :position of :total',
        'actions' => 'Actions for :section',
        'move_up' => 'Move :section up',
        'move_down' => 'Move :section down',
        'hide' => 'Hide :section',
        'show' => 'Show :section',
        'duplicate' => 'Duplicate :section',
        'delete' => 'Delete :section',
        'add' => 'Add section',
    ],

    'delete' => [
        'title' => 'Delete section',
        'confirm' => 'Delete “:section”? Its content is deleted with it. To keep the content, hide the section instead.',
        'submit' => 'Delete section',
        'cancel' => 'Cancel',
    ],

    'picker' => [
        'title' => 'Add a section',
        'choose_type' => 'What should the new section show?',
        'choose_variant' => 'Choose a layout for “:type”',
        'variants' => 'Layout',
        'back' => 'Back to section types',
        'position' => 'Place it',
        'at_end' => 'At the end of the page',
        'after' => 'After :section',
        'submit' => 'Add section',
        'cancel' => 'Cancel',
    ],

    'form' => [
        'title' => 'Edit “:section”',
        'look' => 'Layout and menu',
        'save' => 'Save changes',
        'saving' => 'Saving…',
        'saved' => 'Saved',
        'not_saved' => 'Not saved',
        'errors' => 'Some fields need attention:',
        'failed' => 'Could not save. Check your connection and try again.',
        'empty_title' => 'No sections yet',
        'empty_body' => 'Add your first section to start building the page.',
        'unknown_type' => 'This kind of section is no longer available. You can hide it or delete it.',
        'hidden_note' => 'This section is hidden, so visitors do not see it.',
    ],

    'preview' => [
        'title' => 'Preview',
        'frame' => 'Live preview of :website',
        'language' => 'Preview language',
        'device' => 'Preview width',
        'mobile' => 'Phone',
        'desktop' => 'Desktop',
        'reload' => 'Reload preview',
    ],

    'fields' => [
        'type' => 'section type',
        'variant' => 'layout',
        'after' => 'position',
        'in_menu' => 'show in the website menu',
        'is_visible' => 'visibility',
        'direction' => 'direction',
    ],

    'hints' => [
        'in_menu' => 'Adds a link to this section to the menu at the top of the website.',
    ],

    'categories' => [
        'content' => 'Content',
        'profile_bound' => 'From your profile',
        'catalog_bound' => 'From your services',
        'form' => 'Forms',
    ],

    'types' => [
        'hero' => 'The first thing visitors see: your name, your headline and a button.',
        'about' => 'A short introduction to you and your work.',
        'services' => 'Your services and prices, always in step with your services list.',
        'contact' => 'A form visitors use to send you a message.',
        'social' => 'Your social links and a closing line at the bottom of the page.',
        'features' => 'A few reasons to choose you, each with an icon.',
        'stats' => 'Big numbers that show your experience, such as projects delivered.',
        'cta' => 'A short invitation with one button that turns visitors into clients.',
        'faq' => 'Answers to the questions clients ask most often.',
        'gallery' => 'Your photos in a grid, a masonry or a carousel. Visitors can open each one full size.',
        'portfolio' => 'Selected projects with an image, a category, a short description and a link.',
        'testimonials' => 'Quotes from your clients, with their names, roles and photos.',
        'logos' => 'The logos of the clients and partners you have worked with.',
    ],

    'variants' => [
        'centered' => 'Centered',
        'split' => 'Text beside an image',
        'cover' => 'Full-width image',
        'text' => 'Text',
        'image' => 'Text and image',
        'cards' => 'Cards',
        'icons' => 'Icons',
        'list' => 'List',
        'grid' => 'Grid',
        'form' => 'Form',
        'footer' => 'Footer',
        'accordion' => 'Expandable list',
        'columns' => 'Two columns',
        'band' => 'Full-width band',
        'boxed' => 'Card',
        'masonry' => 'Masonry',
        'carousel' => 'Carousel',
        'row' => 'Row',
    ],

    'status' => [
        'added' => 'The “:section” section is added.',
        'saved' => 'Your changes to “:section” are saved.',
        'moved' => '“:section” is now section :position of :total.',
        'shown' => '“:section” is visible on your website again.',
        'hidden' => '“:section” is hidden. Visitors no longer see it.',
        'duplicated' => 'A copy of “:section” is added after it.',
        'deleted' => '“:section” is deleted.',
        'failed' => 'That did not work. Try again.',
    ],
];
