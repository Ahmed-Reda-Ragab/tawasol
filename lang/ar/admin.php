<?php

declare(strict_types=1);

return [

    'two_factor_required' => 'فعّل التحقق بخطوتين أولًا لفتح لوحة الإدارة.',

    'search' => 'بحث',
    'clear_search' => 'مسح البحث',
    'no_results' => 'لا توجد نتائج',
    'joined' => 'تاريخ التسجيل',
    'new_tab' => '(يفتح في علامة تبويب جديدة)',

    'users' => [
        'search' => 'ابحث بالاسم أو البريد الإلكتروني',
        'status' => 'الحالة',
        'verified' => 'بريد مؤكَّد',
        'unverified' => 'بريد غير مؤكَّد',
        'staff' => 'فريق تواصل',
        'two_factor' => 'تحقق بخطوتين',
    ],

    'workspaces' => [
        'search' => 'ابحث باسم المساحة أو بريد المالك',
        'name' => 'مساحة العمل',
        'owner' => 'المالك',
        'members' => 'الأعضاء',
        'language' => 'اللغة الافتراضية',
    ],

    'websites' => [
        'search' => 'ابحث بالاسم أو العنوان أو الرابط',
        'status' => 'الحالة',
        'any_status' => 'كل الحالات',
        'name' => 'الموقع',
        'address' => 'العنوان',
        'published' => 'النسخة المنشورة',
        'created' => 'تاريخ الإنشاء',
        'deleted' => 'حذفه صاحبه',
        'details' => 'التفاصيل',
        'workspace' => 'مساحة العمل',
        'workspace_deleted' => 'مساحة عمل محذوفة',
        'languages' => 'اللغات',
        'version' => 'النسخة :number، نُشرت في :date',
        'never_published' => 'لم يُنشر قط',
        'suspended_since' => 'معلّق منذ',
        'suspend_title' => 'تعليق هذا الموقع',
        'suspend_intro' => 'سيرى الزوار صفحة محايدة تفيد بأن الموقع غير متاح، ولن يتمكن صاحبه من نشره حتى يُرفع التعليق. وتُعدّ البلاغات المفتوحة عنه معالَجة.',
        'lift_title' => 'رفع التعليق',
        'lift_intro' => 'يستعيد الموقع حالته السابقة، فإن كان منشورًا عاد الزوار يرونه فورًا.',
        'reason' => 'السبب',
        'reason_hint' => 'يُحفظ في سجل التدقيق، ولا يراه صاحب الموقع.',
        'owner_message' => 'الرسالة إلى صاحب الموقع',
        'owner_message_hint' => 'يراها صاحب الموقع في لوحة التحكم. اذكر السبب وما المطلوب منه، ولا تذكر من أبلغ عن الموقع.',
        'suspend' => 'تعليق الموقع',
        'lift' => 'رفع التعليق',
        'suspended' => 'عُلّق الموقع «:name».',
        'unsuspended' => 'رُفع التعليق عن الموقع «:name».',
        'not_suspended' => 'هذا الموقع غير معلّق.',
        'deleted_notice' => 'حذف صاحب هذا الموقع موقعه، فلا يمكن تعليقه.',
        'reports' => 'البلاغات',
        'no_reports' => 'لم يُبلغ أحد عن هذا الموقع.',
    ],

    'abuse_reports' => [
        'filter' => 'تصفية البلاغات حسب الحالة',
        'all' => 'الكل',
        'empty' => 'لا توجد بلاغات هنا',
        'status' => 'الحالة',
        'save' => 'حفظ',
        'updated' => 'حُفظت حالة البلاغ.',
        'reporter' => 'المُبلِّغ:',
        'anonymous' => 'مجهول',
        'reviewed_by' => 'راجعه:',
        'open_website' => 'فتح الموقع',
        'website_gone' => 'لم يعد الموقع موجودًا.',
        'open_count' => 'بلاغات مفتوحة: :count',
    ],

    'audit' => [
        'title' => 'السجل',
        'empty' => 'لم يغيّر فريق تواصل شيئًا هنا.',
        'by' => 'بواسطة :name',
        'former_staff' => 'عضو سابق في الفريق',
        'actions' => [
            'website_suspended' => 'تعليق الموقع',
            'website_unsuspended' => 'رفع التعليق',
            'abuse_report_status_changed' => 'تغيير حالة البلاغ',
            'beta_invite_created' => 'إنشاء الدعوة',
            'beta_invite_updated' => 'تعديل الدعوة',
            'beta_invite_deleted' => 'سحب الدعوة',
            'waitlist_approved' => 'دعوة من قائمة الانتظار',
        ],
    ],

    'stats' => [
        'users' => 'المستخدمون',
        'users_this_week' => 'مستخدمون جدد هذا الأسبوع',
        'users_verified' => 'أكّدوا بريدهم الإلكتروني',
        'workspaces' => 'مساحات العمل',
    ],

    'health' => [
        'title' => 'سلامة المنصة',
        'failed_jobs' => 'مهام متعثرة',
        'failed_jobs_hint' => 'منذ البداية. اعرضها بالأمر php artisan queue:failed.',
        'failed_alerts' => 'تنبيهات لم تُرسل',
        'failed_alerts_hint' => 'تنبيهات أصحاب المواقع التي تعذّر إرسالها خلال آخر :days أيام.',
    ],

    'moderation' => [
        'title' => 'الإشراف',
        'open_reports' => 'بلاغات مفتوحة',
        'suspended_websites' => 'مواقع معلّقة',
        'view' => 'عرض',
    ],

];
