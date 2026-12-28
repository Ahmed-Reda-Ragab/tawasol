<?php

declare(strict_types=1);

return [
    'fields' => [
        'file' => 'image',
    ],

    'placeholder' => 'Upload an image',

    'in_use' => 'This image is shown on your website. Remove it from those sections first, then delete it.',
    'in_use_published' => 'This image is shown on your published website. Remove it from the website and update the site first, then delete it.',

    'validation' => [
        'type' => 'Choose a JPEG, PNG or WebP image.',
        'too_big' => 'The image can be at most :max MB.',
        'too_many_pixels' => 'The image can be at most :width × :height pixels.',
        'storage_full' => 'Your plan\'s storage is full. Delete images you no longer use, or upgrade your plan.',
        'not_in_library' => 'Choose an image from this website\'s library.',
    ],
];
