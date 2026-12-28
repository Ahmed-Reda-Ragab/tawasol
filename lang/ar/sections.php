<?php

declare(strict_types=1);

return [
    'types' => [
        'hero' => 'الواجهة',
        'about' => 'نبذة عني',
        'services' => 'الخدمات',
        'contact' => 'التواصل',
        'social' => 'الروابط والتذييل',
    ],

    'fields' => [
        'title' => 'العنوان',
        'subtitle' => 'العنوان الفرعي',
        'button_label' => 'نص الزر',
        'show_photo' => 'إظهار الصورة الشخصية',
        'body' => 'النص',
        'intro' => 'مقدمة',
        'show_prices' => 'إظهار الأسعار',
        'success_message' => 'الرسالة بعد الإرسال',
        'show_email' => 'إظهار البريد الإلكتروني',
        'show_phone' => 'إظهار رقم الهاتف',
        'note' => 'جملة ختامية',
        'image' => 'الصورة',
        'caption' => 'التعليق',
        'alt' => 'وصف الصورة',
    ],

    'hints' => [
        'hero_title' => 'اتركه فارغًا لإظهار اسمك من الملف المهني.',
        'hero_subtitle' => 'اتركه فارغًا لإظهار مسماك المهني.',
        'about_body' => 'اتركه فارغًا لإظهار النبذة من ملفك المهني.',
    ],

    'defaults' => [
        'hero' => ['button_label' => 'تواصل معي'],
        'about' => ['title' => 'نبذة عني'],
        'services' => ['title' => 'خدماتي'],
        'contact' => [
            'title' => 'تواصل معي',
            'intro' => 'اكتب لي عن احتياجك وسأرد عليك في أقرب وقت.',
            'button_label' => 'إرسال',
            'success_message' => 'شكرًا لتواصلك، وصلتني رسالتك وسأرد عليك قريبًا.',
        ],
        'social' => ['title' => 'تابعني'],
    ],

    'rich_text_hint' => 'يمكنك استخدام فقرات وعناوين صغيرة وقوائم وروابط. تُحذف أي تنسيقات أخرى.',
    'image_coming' => 'رفع الصور يصل مع محرر الموقع.',
    'add_item' => 'إضافة عنصر',
    'remove_item' => 'إزالة العنصر',
    'item_field' => ':field في العنصر :position',
];
