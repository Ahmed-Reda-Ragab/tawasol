<?php

declare(strict_types=1);

/*
 * Preset names and the demo copy new websites start with, in the website's language.
 * Keys under "sections" override the section type's defaults.
 */
return [
    'freelancer' => [
        'name' => 'موقع فريلانسر',
        'description' => 'صفحة واحدة تعرض من أنت وخدماتك وطريقة التواصل معك.',
        'sections' => [
            'hero' => [
                'button_label' => 'اطلب عرض سعر',
            ],
            'about' => [
                'title' => 'من أنا',
            ],
            'services' => [
                'title' => 'خدماتي',
                'intro' => 'خدمات مصممة على مقاس مشروعك، من الفكرة حتى التسليم.',
            ],
            'contact' => [
                'title' => 'عندك مشروع؟',
                'intro' => 'احكِ لي عن مشروعك وميزانيتك والموعد المناسب لك، وسأرد عليك خلال يوم عمل.',
                'button_label' => 'أرسل طلبك',
            ],
            'social' => [
                'title' => 'تابع أعمالي',
                'note' => 'متاح لمشاريع جديدة.',
            ],
        ],
    ],
];
