<?php

declare(strict_types=1);

return [

    'failed' => 'البريد الإلكتروني أو كلمة المرور غير صحيحة.',
    'password' => 'كلمة المرور غير صحيحة.',
    'throttle' => 'محاولات دخول كثيرة. حاول مرة أخرى بعد :seconds ثانية.',

    'logout' => 'تسجيل الخروج',
    'password_hint' => '8 أحرف على الأقل.',

    'login' => [
        'title' => 'تسجيل الدخول إلى حسابك',
        'submit' => 'دخول',
        'remember' => 'تذكرني على هذا الجهاز',
        'forgot' => 'نسيت كلمة المرور؟',
        'no_account' => 'جديد على تواصل؟',
        'register_link' => 'أنشئ حسابًا',
    ],

    'register' => [
        'title' => 'أنشئ حسابك',
        'intro' => 'موقعك وطلبات عملائك في مكان واحد. ابدأ مجانًا.',
        'submit' => 'إنشاء الحساب',
        'have_account' => 'لديك حساب بالفعل؟',
        'login_link' => 'سجّل الدخول',
    ],

    'forgot' => [
        'title' => 'استعادة كلمة المرور',
        'intro' => 'اكتب البريد الإلكتروني الذي سجّلت به، وسنرسل لك رابطًا لاختيار كلمة مرور جديدة.',
        'submit' => 'إرسال الرابط',
        'back' => 'العودة لتسجيل الدخول',
    ],

    'reset' => [
        'title' => 'اختر كلمة مرور جديدة',
        'submit' => 'حفظ كلمة المرور',
    ],

    'verify' => [
        'title' => 'راجع بريدك الإلكتروني',
        'intro' => 'أرسلنا رابط التأكيد إلى :email. افتحه لتأكيد عنوانك.',
        'resend' => 'أرسل الرابط مرة أخرى',
        'banner' => 'أكّد بريدك الإلكتروني لتتمكن من نشر موقعك.',
        'banner_action' => 'إعادة إرسال الرابط',
        'later' => 'لاحقًا، انتقل إلى لوحة التحكم',
    ],

    'confirm_password' => [
        'title' => 'أكّد كلمة المرور',
        'intro' => 'هذه منطقة محمية. اكتب كلمة المرور للمتابعة.',
        'submit' => 'تأكيد',
    ],

    'two_factor' => [
        'title' => 'التحقق بخطوتين',
        'intro' => 'اكتب الرمز المكوّن من 6 أرقام من تطبيق المصادقة.',
        'recovery_intro' => 'اكتب أحد رموز الاسترداد.',
        'code' => 'رمز التحقق',
        'recovery_code' => 'رمز الاسترداد',
        'use_recovery' => 'استخدم رمز استرداد بدلًا من ذلك',
        'use_code' => 'استخدم رمز التحقق بدلًا من ذلك',
        'submit' => 'تحقق',
    ],

    // Fortify reports these as session('status') keys; the flash partial shows the text.
    'status' => [
        'verification-link-sent' => 'أرسلنا رابط تأكيد جديدًا إلى بريدك الإلكتروني.',
        'email-verified' => 'تم تأكيد بريدك الإلكتروني.',
        'profile-information-updated' => 'تم حفظ إعدادات حسابك.',
        'password-updated' => 'تم تغيير كلمة المرور.',
        'two-factor-authentication-enabled' => 'امسح رمز QR، ثم اكتب رمزًا لإكمال تفعيل التحقق بخطوتين.',
        'two-factor-authentication-confirmed' => 'تم تفعيل التحقق بخطوتين.',
        'two-factor-authentication-disabled' => 'تم إيقاف التحقق بخطوتين.',
        'recovery-codes-generated' => 'تم إنشاء رموز استرداد جديدة. الرموز القديمة لم تعد تعمل.',
    ],

];
