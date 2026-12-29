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

];
