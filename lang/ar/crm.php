<?php

declare(strict_types=1);

return [
    'title' => 'العملاء المحتملون',
    'intro' => 'طلبات زوار مواقعك، الأحدث أولًا. بادر بالرد، ثم حدِّث حالة كل عميل محتمل كلما تقدمت في التعامل معه.',
    'unnamed' => 'بدون اسم',
    'removed_website' => 'موقع محذوف',
    'yes' => 'نعم',
    'no' => 'لا',
    'list_separator' => '، ',
    'new_count' => 'جديد: :count',

    'statuses' => [
        'new' => 'جديد',
        'contacted' => 'تم التواصل',
        'qualified' => 'مؤهَّل',
        'proposal_sent' => 'أُرسل العرض',
        'won' => 'تم التعاقد',
        'lost' => 'لم يتم التعاقد',
    ],

    'form_types' => [
        'contact' => 'تواصل',
        'callback' => 'طلب مكالمة',
        'service_request' => 'طلب خدمة',
        'consultation' => 'طلب استشارة',
        'whatsapp' => 'واتساب',
        'appointment' => 'طلب موعد',
    ],

    'filters' => [
        'statuses' => 'التصفية حسب الحالة',
        'all' => 'الكل',
        'website' => 'الموقع',
        'all_websites' => 'كل المواقع',
        'apply' => 'تطبيق',
    ],

    'list' => [
        'caption' => 'العملاء المحتملون',
        'contact' => 'جهة التواصل',
        'form' => 'النموذج',
        'message' => 'الرسالة',
        'website' => 'الموقع',
        'received' => 'وقت الوصول',
        'status' => 'الحالة',
        'open' => 'فتح',
    ],

    'empty' => [
        'title' => 'لا يوجد عملاء محتملون بعد',
        'body' => 'عندما يملأ أحد الزوار نموذجًا في أحد مواقعك، يظهر طلبه هنا ونرسل إليك بريدًا إلكترونيًا.',
        'filtered_title' => 'لا يوجد عملاء محتملون يطابقون هذه التصفية',
        'filtered_body' => 'اختر حالة أو موقعًا آخر، أو اعرض جميع العملاء المحتملين.',
        'show_all' => 'عرض جميع العملاء المحتملين',
    ],

    'show' => [
        'received' => 'وصل :time',
        'actions' => 'إجراءات سريعة',
        'call' => 'اتصال',
        'whatsapp' => 'واتساب',
        'email' => 'بريد إلكتروني',
        'answers' => 'إجابات النموذج',
        'answers_intro' => 'بصيغة الأسئلة كما ظهرت للزائر.',
        'no_answers' => 'لا توجد إجابات نموذج لهذا العميل المحتمل.',
        'message' => 'الرسالة',
        'contact' => 'بيانات التواصل',
        'name' => 'الاسم',
        'email_address' => 'البريد الإلكتروني',
        'phone' => 'الهاتف',
        'not_given' => 'غير مذكور',
        'source' => 'المصدر',
        'website' => 'الموقع',
        'section' => 'القسم',
        'service' => 'الخدمة',
        'language' => 'لغة الزائر',
        'referrer' => 'جاء من',
        'received_at' => 'وقت الوصول',
        'utm' => [
            'utm_source' => 'مصدر الحملة',
            'utm_medium' => 'وسيط الحملة',
            'utm_campaign' => 'اسم الحملة',
            'utm_term' => 'كلمة الحملة',
            'utm_content' => 'محتوى الحملة',
        ],
        'status' => 'الحالة',
        'status_field' => 'حالة العميل المحتمل',
        'save_status' => 'حفظ الحالة',
        'activity' => 'سجل النشاط',
    ],

    'activity' => [
        'created' => 'وصل: :form',
        'created_without_form' => 'أُضيف العميل المحتمل',
        'status_changed' => 'غيّر :actor الحالة من «:from» إلى «:to»',
        'status_changed_by_system' => 'تغيّرت الحالة من «:from» إلى «:to»',
        'appointment_confirmed' => 'أكّد :actor الموعد في :time',
        'appointment_proposed' => 'اقترح :actor موعدًا آخر: :time',
        'appointment_status' => 'غيّر :actor حالة الموعد إلى «:to»',
        'notified_email' => '(أُرسل بريد إلكتروني إلى الزائر)',
        'notified_whatsapp' => '(جُهّزت رسالة واتساب)',
        'someone' => 'أحد أعضاء الفريق',
    ],

    'status_updated' => 'تم تحديث حالة العميل المحتمل.',

    'whatsapp' => [
        'greeting' => 'مرحبًا :name، شكرًا لتواصلك معنا.',
        'greeting_unnamed' => 'مرحبًا، شكرًا لتواصلك معنا.',
    ],
];
