<?php

declare(strict_types=1);

/*
 * Ready-made questions (S28): the name shown in the editor, then each question's words. The
 * options of a question keep the same order in every language.
 */
return [
    'logo' => [
        'name' => 'Logo request',
        'questions' => [
            'business_name' => ['label' => 'What is your business name, as the logo should show it?'],
            'business_type' => ['label' => 'What does your business offer, and to whom?'],
            'style' => ['label' => 'Which style feels closest to you?', 'options' => ['Simple and modern', 'Classic', 'Luxurious', 'Playful', 'Arabic lettering', 'Not sure yet']],
            'colors' => ['label' => 'Any colours you like, or want to avoid?'],
            'uses' => ['label' => 'Where will you use the logo?', 'options' => ['Social media', 'Website', 'Shop sign', 'Packaging', 'Print']],
            'references' => ['label' => 'Pictures of logos you like, or your current logo'],
        ],
    ],
    'photo_session' => [
        'name' => 'Photo session request',
        'questions' => [
            'session' => ['label' => 'What kind of session is it?', 'options' => ['Portrait', 'Family', 'Engagement or wedding', 'Products', 'Food or place', 'Event']],
            'date' => ['label' => 'Which date suits you?'],
            'place' => ['label' => 'Where would you like the session?', 'options' => ['In the studio', 'Outdoors', 'At your place', 'Not sure yet']],
            'count' => ['label' => 'How many people or products?'],
            'delivery' => ['label' => 'How would you like to receive the photos?', 'options' => ['Digital files', 'Prints', 'Album', 'Short video']],
            'references' => ['label' => 'Photos in the style you want'],
        ],
    ],
    'video' => [
        'name' => 'Video editing request',
        'questions' => [
            'kind' => ['label' => 'What kind of video is it?', 'options' => ['Reel or short video', 'Advert', 'YouTube video', 'Event or wedding', 'Introduction video', 'Course']],
            'footage' => ['label' => 'Is the footage ready?'],
            'length' => ['label' => 'How long should the final video be?', 'options' => ['Under a minute', '1 to 5 minutes', '5 to 15 minutes', 'Over 15 minutes']],
            'count' => ['label' => 'How many videos do you need?'],
            'channels' => ['label' => 'Where will you publish it?', 'options' => ['Instagram', 'TikTok', 'YouTube', 'Facebook', 'TV or a display screen']],
            'links' => ['label' => 'Links to videos whose style you like'],
        ],
    ],
];
