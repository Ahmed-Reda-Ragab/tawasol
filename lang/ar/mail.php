<?php

declare(strict_types=1);

return [

    // Shared by every email (resources/views/vendor/notifications, vendor/mail).
    'greeting' => 'مرحبًا،',
    'greeting_error' => 'عذرًا،',
    'salutation' => 'مع التحية،',
    'button_fallback' => 'إذا لم يعمل زر ":action"، انسخ الرابط التالي وافتحه في المتصفح:',
    'rights' => 'جميع الحقوق محفوظة.',

    'reset' => [
        'subject' => 'إعادة تعيين كلمة المرور',
        'intro' => 'وصلنا طلب لإعادة تعيين كلمة المرور لحسابك.',
        'action' => 'اختر كلمة مرور جديدة',
        'expires' => 'الرابط صالح لمدة :count دقيقة.',
        'ignore' => 'إذا لم تطلب ذلك، تجاهل هذه الرسالة وستبقى كلمة المرور كما هي.',
    ],

    'verify' => [
        'subject' => 'أكّد بريدك الإلكتروني',
        'intro' => 'أهلًا بك في تواصل. اضغط على الزر لتأكيد بريدك الإلكتروني.',
        'action' => 'تأكيد البريد الإلكتروني',
        'expires' => 'الرابط صالح لمدة :count دقيقة.',
        'ignore' => 'إذا لم تنشئ حسابًا، تجاهل هذه الرسالة.',
    ],

];
