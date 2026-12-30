<?php

declare(strict_types=1);

/*
 * Tawasol's legal pages (P4-11): /legal/terms, /legal/privacy, /legal/acceptable-use and
 * /legal/data-processing, from resources/content/legal/{ar,en}/*.md. The texts are DRAFTS
 * written for a lawyer's review (board task S17-F1); nothing here is legal advice.
 *
 * - reviewed: false shows a "draft, pending legal review" note on every legal page. Set
 *   LEGAL_REVIEWED=true only once the lawyer approved the texts and the placeholders below.
 * - version: the version of the terms a new account accepts, stored on the user with the
 *   time (users.terms_version, users.terms_accepted_at). Change it whenever the texts change:
 *   once reviewed is true, everyone who agreed to another version is asked to agree again on
 *   their next dashboard visit (EnsureTermsAccepted, Q16).
 * - effective_date, company, contact_email, governing_law, courts: printed in the texts.
 *   A value may be one string or one per language. Anything in [[double brackets]] is a
 *   placeholder still to be decided and is highlighted on the page.
 * - subprocessors: who processes personal data for Tawasol, listed in the privacy policy
 *   and the data-processing terms. Hosting (Q1) and the payment gateway (Q4) are not chosen.
 */

return [

    'reviewed' => (bool) env('LEGAL_REVIEWED', false),

    'version' => env('LEGAL_VERSION', '2027-01-draft-3'),

    'effective_date' => env('LEGAL_EFFECTIVE_DATE', '[[Effective date: set on launch day]]'),

    'company' => [
        'name' => [
            'ar' => env('LEGAL_COMPANY_NAME_AR', '[[الاسم القانوني للشركة]]'),
            'en' => env('LEGAL_COMPANY_NAME_EN', '[[Company legal name]]'),
        ],
        'address' => [
            'ar' => env('LEGAL_COMPANY_ADDRESS_AR', '[[عنوان الشركة المسجل]]'),
            'en' => env('LEGAL_COMPANY_ADDRESS_EN', '[[Registered company address]]'),
        ],
    ],

    'contact_email' => env('LEGAL_CONTACT_EMAIL', '[[privacy@your-domain]]'),

    'governing_law' => [
        'ar' => env('LEGAL_GOVERNING_LAW_AR', '[[القانون الحاكم، مثل قوانين جمهورية مصر العربية]]'),
        'en' => env('LEGAL_GOVERNING_LAW_EN', '[[Governing law, e.g. the laws of the Arab Republic of Egypt]]'),
    ],

    'courts' => [
        'ar' => env('LEGAL_COURTS_AR', '[[المحاكم المختصة، مثل محاكم القاهرة]]'),
        'en' => env('LEGAL_COURTS_EN', '[[Competent courts, e.g. the courts of Cairo]]'),
    ],

    'subprocessors' => [
        [
            'name' => env('LEGAL_SUBPROCESSOR_HOSTING', '[[Hosting provider (Q1)]]'),
            'purpose' => ['ar' => 'استضافة التطبيق وقاعدة البيانات والملفات', 'en' => 'Hosting the application, the database and the files'],
            'location' => '[[Country]]',
        ],
        [
            'name' => env('LEGAL_SUBPROCESSOR_MAIL', '[[Email delivery provider]]'),
            'purpose' => ['ar' => 'إرسال رسائل البريد الإلكتروني للحسابات والتنبيهات والفواتير', 'en' => 'Sending account, alert and billing emails'],
            'location' => '[[Country]]',
        ],
        [
            'name' => 'Telegram Messenger',
            'purpose' => ['ar' => 'إيصال تنبيهات تيليجرام التي يختار صاحب الموقع تلقيها', 'en' => 'Delivering the Telegram alerts an owner chooses to receive'],
            'location' => '[[Confirm]]',
        ],
        [
            'name' => 'Cloudflare Turnstile',
            'purpose' => ['ar' => 'التحقق من أن مُرسل النموذج إنسان، عند تفعيله', 'en' => 'Checking that a form sender is a person, when it is turned on'],
            'location' => '[[Confirm]]',
        ],
        [
            'name' => env('LEGAL_SUBPROCESSOR_PAYMENTS', '[[Payment gateway (Q4), not used yet]]'),
            'purpose' => ['ar' => 'تحصيل المدفوعات بالبطاقة', 'en' => 'Taking card payments'],
            'location' => '[[Country]]',
        ],
        [
            'name' => env('LEGAL_SUBPROCESSOR_BACKUPS', '[[Backup storage provider]]'),
            'purpose' => ['ar' => 'حفظ النسخ الاحتياطية', 'en' => 'Keeping the backups'],
            'location' => '[[Country]]',
        ],
    ],

];
