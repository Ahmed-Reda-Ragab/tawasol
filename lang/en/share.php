<?php

declare(strict_types=1);

/*
 * The share kit (P2-13): a published website's link, QR code and ready messages.
 * "message" is sent to the website's visitors-to-be, in the message's language.
 */
return [
    'title' => 'Share your website',
    'description' => 'Your link, a QR code for print, and ready messages for WhatsApp and Telegram.',
    'link' => 'Your website address',
    'copy' => 'Copy link',
    'copied' => 'Link copied',
    'copy_failed' => 'Could not copy. Select the text and copy it yourself.',

    'qr' => [
        'title' => 'QR code',
        'hint' => 'People scan it with their phone camera to open your website. Put it on your business card, flyers or shop window.',
        'alt' => 'QR code that opens :address',
        'png' => 'Download PNG',
        'svg' => 'Download SVG',
        'formats' => 'PNG suits messages and social media; SVG stays sharp at any print size.',
    ],

    'messages' => [
        'title' => 'Ready messages',
        'hint' => 'Change the text if you like, then send it to your contacts.',
        'label' => 'Message (:language)',
        'whatsapp' => 'Send on WhatsApp',
        'telegram' => 'Send on Telegram',
        'copy' => 'Copy message',
        'copied' => 'Message copied',
    ],

    'message' => 'Hello! My website is now online. You can see my work and contact me directly here:',
];
