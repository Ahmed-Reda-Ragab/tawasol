<?php

declare(strict_types=1);

/*
 * The form sections on the public websites (plan §6.2, D16): field labels, options and
 * messages. They follow the website's language; the editor shows them in the dashboard's.
 */
return [
    'addons' => 'الإضافات',
    'addons_for' => 'إضافات «:service»',

    'fields' => [
        'name' => 'الاسم',
        'phone' => 'رقم الهاتف',
        'email' => 'البريد الإلكتروني',
        'message' => 'رسالتك',
        'details' => 'تفاصيل طلبك',
        'description' => 'بإيجاز، ما الذي تودّ مناقشته؟',
        'note' => 'هل تودّ إضافة شيء؟',
        'company' => 'الشركة أو الجهة',
        'consent' => 'الموافقة',
        'service' => 'الخدمة',
        'topic' => 'الموضوع أو الخدمة',
        'budget' => 'الميزانية',
        'timeline' => 'متى تحتاج إليها؟',
        'preferred_contact' => 'كيف تفضّل أن أتواصل معك؟',
        'preferred_day' => 'اليوم المفضّل',
        'time_window' => 'أنسب وقت للاتصال',
        'appointment_day' => 'يوم الموعد',
        'time_preference' => 'الوقت المفضّل',
        'preferred_time' => 'الساعة التي تناسبك',
        'notes' => 'ملاحظات',
    ],

    'options' => [
        'timeline' => [
            'asap' => 'في أقرب وقت',
            'month' => 'خلال شهر',
            'later' => 'لاحقًا',
        ],
        'preferred_contact' => [
            'call' => 'مكالمة هاتفية',
            'whatsapp' => 'واتساب',
            'email' => 'البريد الإلكتروني',
            'video' => 'مكالمة فيديو',
            'in_person' => 'لقاء شخصي',
        ],
        'time_window' => [
            'morning' => 'صباحًا',
            'afternoon' => 'بعد الظهر',
            'evening' => 'مساءً',
        ],
        'time_preference' => [
            'morning' => 'صباحًا',
            'afternoon' => 'بعد الظهر',
            'evening' => 'مساءً',
            'specific' => 'ساعة محددة',
        ],
    ],

    'question_types' => [
        'short_text' => 'إجابة قصيرة',
        'long_text' => 'إجابة طويلة',
        'number' => 'رقم',
        'choice' => 'اختيار من قائمة',
        'multi_choice' => 'اختيارات متعددة',
        'date' => 'تاريخ',
        'yes_no' => 'نعم أو لا',
        'file' => 'صور أو ملفات PDF',
    ],

    'yes' => 'نعم',
    'no' => 'لا',
    'choose' => 'اختر…',
    'required' => 'مطلوب',
    'required_note' => 'الحقول المميزة بعلامة * مطلوبة.',
    'submit' => 'إرسال',
    'success' => 'شكرًا لك، وصل طلبك وسأرد عليك قريبًا.',
    'consent_default' => 'أوافق على التواصل معي بشأن طلبي.',
    'privacy_line' => 'بإرسال هذا النموذج، توافق على أن يتلقى :owner بياناتك.',
    'privacy_link' => 'إشعار الخصوصية',

    'steps' => [
        'label' => 'خطوات النموذج',
        'progress' => 'الخطوة :current من :total: :title',
        'next' => 'التالي',
        'back' => 'السابق',
        'request' => 'طلبك',
        'details' => 'بياناتك',
        'questions' => 'أسئلة إضافية',
    ],

    'whatsapp' => [
        'continue' => 'المتابعة عبر واتساب',
        'opening' => 'مرحبًا، أرسلت إليك للتو :form عبر موقعك.',
        'forms' => [
            'contact' => 'رسالة',
            'callback' => 'طلب مكالمة',
            'service_request' => 'طلب خدمة',
            'consultation' => 'طلب استشارة',
            'appointment' => 'طلب موعد',
        ],
    ],

    'sending' => 'جارٍ الإرسال…',

    // Questions that take files (S27).
    'files' => [
        'hint' => 'صور JPG أو PNG أو WebP أو ملفات PDF. الحد الأقصى: :count ملفات، وحجم كل ملف :size ميجابايت.',
        'type' => 'نقبل صور JPG وPNG وWebP وملفات PDF فقط.',
        'size' => 'أحد الملفات أكبر من :size ميجابايت. اختر ملفًا أصغر.',
        'count' => 'يمكنك إرفاق :count ملفات بحد أقصى.',
        'total' => 'حجم الملفات معًا كبير جدًا. يُرجى ألا يتجاوز مجموعها :total ميجابايت.',
    ],

    'errors' => [
        'expired' => 'بقيت هذه الصفحة مفتوحة وقتًا طويلًا. يُرجى إرسال طلبك مرة أخرى.',
        'challenge' => 'يُرجى التأكيد أنك لست روبوتًا، ثم الإرسال مرة أخرى.',
        'failed' => 'تعذّر إرسال طلبك الآن. يُرجى المحاولة مرة أخرى بعد قليل.',
        'network' => 'تعذّر إرسال طلبك. تحقّق من اتصالك بالإنترنت وحاول مرة أخرى.',
        'appointments_off' => 'استقبال طلبات المواعيد متوقف على هذا الموقع حاليًا. يُرجى التواصل بطريقة أخرى.',
        'closed_day' => 'نعتذر، لا نعمل يوم :day. يُرجى اختيار يوم آخر.',
        'phone_invalid' => 'أدخل رقم هاتف يمكننا الاتصال بك عليه، مثل 010 1234 5678.',
    ],
];
