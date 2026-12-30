<?php

declare(strict_types=1);

return [

    // Tawasol's legal pages (P4-11), drafts until a lawyer reviews them.
    'label' => 'Legal',

    'documents' => [
        'terms' => 'Terms of Service',
        'privacy' => 'Privacy Policy',
        'acceptable-use' => 'Acceptable Use Policy',
        'data-processing' => 'Data Processing Terms',
    ],

    'draft' => [
        'title' => 'Draft, pending legal review',
        'body' => 'This text is a draft that a lawyer has not reviewed yet. It describes how Tawasol works today, but it is not final, and highlighted parts are still to be decided.',
    ],

    'version' => 'Version :version',
    'other_documents' => 'Other legal pages',
    'contact' => 'Questions about these pages? Write to :email.',

    'signup' => [
        'agree' => 'I agree to the :terms and the :privacy.',
        'required' => 'To create an account, please agree to the Terms of Service and the Privacy Policy.',
    ],

    // A new version of the terms, to agree to again (Q16).
    'acceptance' => [
        'title' => 'Our terms have changed',
        'intro' => 'We updated the Terms of Service and the Privacy Policy. Please read and agree to them to keep using your dashboard. Your published websites work as usual and keep receiving leads.',
        'submit' => 'Agree and continue',
        'required' => 'To continue, please agree to the Terms of Service and the Privacy Policy.',
        'changed_again' => 'The terms changed again while you were reading. Please review the new version and agree to it.',
        'decline' => 'Do not agree? You can download your data or delete your account.',
        'export' => 'Export my data',
        'delete' => 'Account settings and deletion',
        'logout' => 'Sign out',
    ],

];
