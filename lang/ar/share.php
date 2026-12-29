<?php

declare(strict_types=1);

/*
 * The share kit (P2-13): a published website's link, QR code and ready messages.
 * "message" is sent to the website's visitors-to-be, in the message's language.
 */
return [
    'title' => 'شارك موقعك',
    'description' => 'رابط موقعك، ورمز QR للطباعة، ورسائل جاهزة للإرسال عبر واتساب وتيليجرام.',
    'link' => 'عنوان موقعك',
    'copy' => 'نسخ الرابط',
    'copied' => 'تم نسخ الرابط',
    'copy_failed' => 'تعذّر النسخ. حدّد النص وانسخه بنفسك.',

    'qr' => [
        'title' => 'رمز QR',
        'hint' => 'يمسحه الناس بكاميرا الهاتف ليفتحوا موقعك مباشرة. ضعه على بطاقة العمل أو المطبوعات أو واجهة المحل.',
        'alt' => 'رمز QR يفتح :address',
        'png' => 'تنزيل PNG',
        'svg' => 'تنزيل SVG',
        'formats' => 'صيغة PNG مناسبة للرسائل ووسائل التواصل، وصيغة SVG تبقى واضحة بأي مقاس للطباعة.',
    ],

    'messages' => [
        'title' => 'رسائل جاهزة',
        'hint' => 'عدّل النص إن أردت، ثم أرسله إلى معارفك.',
        'label' => 'الرسالة (:language)',
        'whatsapp' => 'أرسل عبر واتساب',
        'telegram' => 'أرسل عبر تيليجرام',
        'copy' => 'نسخ الرسالة',
        'copied' => 'تم نسخ الرسالة',
    ],

    'message' => 'مرحبًا! أصبح موقعي متاحًا الآن، ويمكنك من خلاله الاطلاع على أعمالي والتواصل معي مباشرة:',
];
