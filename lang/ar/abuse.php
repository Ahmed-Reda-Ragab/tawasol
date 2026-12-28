<?php

declare(strict_types=1);

/*
 * "Report this site" (P1-21): the form visitors reach from a public website's footer,
 * and the reasons and statuses staff see in the admin area.
 */
return [

    'title' => 'الإبلاغ عن هذا الموقع',
    'intro' => 'أخبر فريق تواصل بما يخالف القواعد في هذا الموقع، فنحن نراجع كل بلاغ. الموقع:',

    'form' => [
        'reason' => 'ما المشكلة؟',
        'choose' => 'اختر سببًا',
        'details' => 'التفاصيل',
        'details_hint' => 'ماذا رأيت، وأين؟ هذا الحقل مطلوب إذا اخترت «سبب آخر».',
        'email' => 'بريدك الإلكتروني (اختياري)',
        'email_hint' => 'فقط إن أردت أن نتمكن من الرد عليك.',
        'leave_empty' => 'اترك هذا الحقل فارغًا',
        'submit' => 'إرسال البلاغ',
        'privacy' => 'لا يطّلع صاحب الموقع على بلاغك ولا على بريدك الإلكتروني.',
    ],

    'sent' => [
        'title' => 'شكرًا على بلاغك',
        'message' => 'سيراجعه فريق تواصل، ويتخذ الإجراء اللازم إن كان الموقع يخالف قواعدنا.',
    ],

    'reasons' => [
        'spam' => 'رسائل مزعجة أو إعلانات غير مرغوب فيها',
        'scam' => 'احتيال أو تصيّد',
        'impersonation' => 'انتحال صفة شخص أو جهة أخرى',
        'illegal' => 'محتوى مخالف للقانون أو ضار',
        'other' => 'سبب آخر',
    ],

    'statuses' => [
        'open' => 'مفتوح',
        'reviewed' => 'تمت مراجعته',
        'actioned' => 'تمت معالجته',
    ],

];
