<?php

declare(strict_types=1);

return [
    'rating' => ':rating out of 5',

    'form' => [
        'rating' => 'Your rating',
        'body' => 'How was it to work together?',
        'body_hint' => 'Write 10 to 1000 characters, and leave out private details.',
        'name' => 'The name shown with your review',
        'name_hint' => 'Your first name alone is fine.',
        'consent' => 'I agree that my review and this name are published on the website of :business and on Tawasol.',
        'consent_name' => 'agreement to publish',
        'submit' => 'Send review',
        'privacy' => 'The website owner can publish or hide your review but cannot edit it. You can delete it at any time from this same link, so keep it.',
    ],

    'client' => [
        'title' => 'Write your review',
        'intro' => 'How was your experience with :business? Your opinion helps others choose.',
        'expired' => 'This link has expired. Ask whoever sent it for a new one.',
        'thanks' => 'Thank you, your review has arrived.',
        'sent' => 'This is the review you sent about :business. Visitors see it only if the website owner publishes it.',
        'delete_hint' => 'Deleting is permanent and takes the review off the website if it was published.',
        'delete' => 'Delete my review',
        'deleted' => 'Your review was deleted.',
    ],

    'owner' => [
        'title' => 'Client reviews',
        'list_intro' => 'What your clients wrote themselves. Choose which ones show on your website; the text cannot be edited. Add the "Client reviews" section to your website to show them.',
        'empty_title' => 'No reviews yet',
        'empty_body' => 'After you win a client and finish the work, open their page and choose "Ask for a review".',
        'card_title' => 'Client review',
        'intro' => 'Finished the work? Ask the client for a review. It shows on your website once you publish it.',
        'waiting' => 'You have asked, and the review has not arrived yet. A new link stops the previous one.',
        'make_link' => 'Ask for a review by link',
        'send_email' => 'Send it by email',
        'link' => 'Review link',
        'link_hint' => 'Send this link to the client now; it will not be shown again. It works once, for 30 days.',
        'link_ready' => 'The link is ready to send.',
        'send_whatsapp' => 'Send on WhatsApp',
        'emailed' => 'The review request was sent to the client\'s email.',
        'no_email' => 'This client has no valid email address.',
        'cannot_ask' => 'This client cannot be asked for a review now.',
        'received' => 'The client sent a review: :rating out of 5.',
        'open' => 'Open reviews',
        'lead' => 'Client\'s page',
        'publish' => 'Publish',
        'hide' => 'Hide',
        'published' => 'The review now shows on your website.',
        'hidden' => 'The review is hidden.',
        'status' => [
            'published' => 'Published',
            'hidden' => 'Hidden',
            'waiting' => 'Waiting for you',
        ],
    ],

    'message' => [
        'greeting' => 'Hello :name,',
        'greeting_unnamed' => 'Hello,',
        'subject' => 'How was it to work with :business?',
        'ask' => 'Thank you for working with :business. We would love your review; it takes about a minute:',
        'action' => 'Write your review',
        'note' => 'This link is yours alone. It works once, for 30 days. If this message was not meant for you, please ignore it.',
    ],
];
