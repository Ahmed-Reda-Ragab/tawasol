<?php

declare(strict_types=1);

namespace Database\Seeders\Demo\Personas;

/**
 * Nadia Soliman, a chartered accountant for small businesses, on the Free plan. Accountant
 * preset on Executive with her own brand colours instead of a palette, a call-back card, and
 * meeting requests around the tax deadline.
 */
final class Accountant
{
    /**
     * @return array<string, mixed>
     */
    public static function persona(): array
    {
        $text = static fn (string $ar, string $en): array => ['ar' => $ar, 'en' => $en];
        $day = ['open' => true, 'opens' => '09:00', 'closes' => '17:00'];

        return [
            'user' => ['name' => 'Nadia Soliman', 'email' => 'nadia@tawasol.test', 'locale' => 'ar'],
            'workspace' => 'نادية سليمان محاسبون قانونيون',
            'plan' => 'free',

            'profile' => [
                'name' => $text('نادية سليمان', 'Nadia Soliman'),
                'headline' => $text('محاسب قانوني، ضرائب ومحاسبة للمشروعات الصغيرة', 'Chartered accountant: tax and bookkeeping for small businesses'),
                'bio' => $text(
                    "زميل جمعية المحاسبين والمراجعين المصرية، وخبرة ١٢ عامًا في مكاتب المراجعة الكبرى.\nأساعد أصحاب المشروعات على فهم أرقامهم والالتزام الضريبي بدون صداع.",
                    "Fellow of the Egyptian Society of Accountants and Auditors, with 12 years at major audit firms.\nI help business owners understand their numbers and stay tax compliant without the headache.",
                ),
                'location' => $text('المعادي، القاهرة', 'Maadi, Cairo'),
                'public_email' => 'nadia@soliman-cpa.test',
                'public_phone' => '01000000150',
                'social_links' => [
                    ['platform' => 'linkedin', 'url' => 'https://www.linkedin.com/in/nadia-soliman-demo'],
                    ['platform' => 'facebook', 'url' => 'https://www.facebook.com/soliman.cpa.demo'],
                ],
                'photo' => 'portrait:131:teal',
            ],
            'certifications' => [
                ['name' => $text('زميل جمعية المحاسبين والمراجعين المصرية', 'Fellow, Egyptian Society of Accountants and Auditors'), 'issuer' => $text('ESAA', 'ESAA'), 'issued_year' => 2018, 'issued_month' => 5],
                ['name' => $text('شهادة المحاسب الإداري المعتمد', 'Certified Management Accountant (CMA)'), 'issuer' => $text('IMA', 'IMA'), 'issued_year' => 2016, 'issued_month' => 11, 'credential_url' => 'https://example.com/credential/cma-nadia'],
            ],
            'locations' => [
                [
                    'name' => $text('مكتب المعادي', 'Maadi office'),
                    'address' => $text('٨ شارع ٢٣١، دجلة، المعادي', '8 Street 231, Degla, Maadi'),
                    'map_url' => 'https://maps.google.com/?q=Degla+Maadi+Cairo',
                    'phone' => '01000000151',
                    'hours' => ['sat' => $day, 'sun' => $day, 'mon' => $day, 'tue' => $day, 'wed' => $day, 'thu' => ['open' => true, 'opens' => '09:00', 'closes' => '13:00'], 'fri' => ['open' => false]],
                ],
            ],

            'services' => [
                ['name' => $text('مسك الدفاتر الشهري', 'Monthly bookkeeping'), 'summary' => $text('قيود يومية وتقارير شهرية واضحة.', 'Daily entries and clear monthly reports.'), 'price_type' => 'hidden', 'currency' => 'EGP'],
                ['name' => $text('الإقرارات الضريبية', 'Tax returns'), 'summary' => $text('ضريبة الدخل والقيمة المضافة والخصم من المنبع.', 'Income tax, VAT and withholding tax.'), 'price_type' => 'hidden', 'currency' => 'EGP'],
                ['name' => $text('الفاتورة الإلكترونية', 'E-invoicing setup'), 'summary' => $text('التسجيل والربط مع منظومة الفاتورة الإلكترونية.', 'Registration and connection to the e-invoicing system.'), 'price_type' => 'hidden', 'currency' => 'EGP'],
                ['name' => $text('دراسات الجدوى', 'Feasibility studies'), 'summary' => $text('دراسة مالية لمشروعك الجديد أو للتمويل البنكي.', 'Financial studies for a new venture or a bank loan.'), 'price_type' => 'hidden', 'currency' => 'EGP'],
            ],

            'websites' => [[
                'name' => 'Nadia Soliman CPA',
                'slug' => 'nadia',
                'preset' => 'accountant',
                'locales' => ['ar', 'en'],
                'daily_visits' => 27,
                'style' => ['colors' => ['primary' => '#1f4e5f', 'accent' => '#8a5a12'], 'font_pair' => 'readex-plex', 'radius' => 'soft', 'footer' => 'columns'],
                'header_action' => 'book_appointment',
                'sections' => [
                    'hero' => [
                        'content' => [
                            'eyebrow' => $text('محاسب قانوني', 'Chartered accountant'),
                            'title' => $text('أرقامك مرتبة، وضرائبك في موعدها', 'Your books in order, your taxes on time'),
                            'subtitle' => $text('محاسبة وضرائب للمشروعات الصغيرة والمتوسطة في القاهرة.', 'Accounting and tax for small and medium businesses in Cairo.'),
                            'button_label' => $text('احجز اجتماعًا', 'Book a meeting'),
                        ],
                    ],
                    'about' => [
                        'content' => [
                            'title' => $text('عن نادية', 'About Nadia'),
                            'body' => $text('<p>عملت ١٢ عامًا في مكاتب المراجعة الكبرى قبل أن أفتح مكتبي في ٢٠١٩. اليوم أخدم أكثر من ٧٠ مشروعًا، من الصيدليات والمطاعم إلى الشركات التقنية.</p>', '<p>I spent twelve years at major audit firms before opening my own office in 2019. Today I serve more than 70 businesses, from pharmacies and restaurants to tech companies.</p>'),
                        ],
                    ],
                    'features' => [
                        'content' => [
                            'title' => $text('لماذا تختارنا', 'Why work with us'),
                            'items' => [
                                ['icon' => 'clock', 'title' => $text('لا غرامات تأخير', 'No late penalties'), 'text' => $text('نذكّرك قبل كل موعد ضريبي.', 'We remind you before every tax deadline.')],
                                ['icon' => 'lock', 'title' => $text('سرية كاملة', 'Full confidentiality'), 'text' => $text('بياناتك المالية لا تخرج من المكتب.', 'Your financial data never leaves the office.')],
                                ['icon' => 'chart', 'title' => $text('تقارير تفهمها', 'Reports you understand'), 'text' => $text('ملخص شهري بلغة بسيطة.', 'A monthly summary in plain language.')],
                            ],
                        ],
                    ],
                    'process' => [
                        'content' => [
                            'title' => $text('خطوات العمل', 'How it works'),
                            'items' => [
                                ['icon' => 'calendar', 'title' => $text('اجتماع تعارف', 'Intro meeting'), 'text' => $text('نفهم نشاطك وما تحتاجه.', 'We learn your business and what you need.')],
                                ['icon' => 'inbox', 'title' => $text('استلام المستندات', 'Documents'), 'text' => $text('ترسل الفواتير والكشوف كل شهر.', 'You send invoices and statements each month.')],
                                ['icon' => 'check-circle', 'title' => $text('التقارير والإقرارات', 'Reports and returns'), 'text' => $text('نسلّم التقارير ونقدّم الإقرارات في موعدها.', 'We deliver the reports and file on time.')],
                            ],
                        ],
                    ],
                    'faq' => [
                        'content' => [
                            'title' => $text('أسئلة متكررة', 'Common questions'),
                            'items' => [
                                ['question' => $text('هل أحتاج محاسبًا وأنا مشروع صغير؟', 'Do I need an accountant as a small business?'), 'answer' => $text('نعم، خصوصًا مع الفاتورة الإلكترونية والقيمة المضافة.', 'Yes, especially now with e-invoicing and VAT.')],
                                ['question' => $text('ما المستندات المطلوبة؟', 'What documents do you need?'), 'answer' => $text('البطاقة الضريبية، السجل التجاري، وكشوف البنك.', 'Your tax card, commercial register and bank statements.')],
                                ['question' => $text('هل تتعاملون مع الشركات الناشئة؟', 'Do you work with startups?'), 'answer' => $text('نعم، ولدينا باقة مخصصة للسنة الأولى.', 'Yes, with a package made for your first year.')],
                                ['question' => $text('هل يمكن العمل عن بُعد؟', 'Can we work remotely?'), 'answer' => $text('بالتأكيد، أغلب عملائنا يرسلون المستندات أونلاين.', 'Of course; most clients send their documents online.')],
                            ],
                        ],
                    ],
                    'appointment' => [
                        'content' => [
                            'title' => $text('احجز اجتماعًا', 'Book a meeting'),
                            'intro' => $text('اجتماع تعارف مجاني لمدة ٣٠ دقيقة في المكتب.', 'A free 30-minute intro meeting at the office.'),
                        ],
                    ],
                ],
                'add' => [
                    [
                        'type' => 'callback', 'after' => 'contact', 'variant' => 'card',
                        'content' => [
                            'title' => $text('نتصل بك', 'We will call you'),
                            'intro' => $text('اترك رقمك، ونتصل بك في الفترة التي تناسبك.', 'Leave your number and we will call when it suits you.'),
                        ],
                    ],
                ],
                'leads' => [
                    ['form' => 'appointment', 'days_ago' => 22, 'name' => 'صيدلية الشفاء', 'phone' => '01000000271', 'email' => 'shefa@example.com', 'service' => 0, 'appointment' => ['in_days' => 2, 'preference' => 'morning', 'status' => 'completed', 'start' => '10:30', 'duration' => 30], 'statuses' => ['contacted', 'proposal_sent', 'won'], 'value' => 3500, 'notes' => ['باقة مسك دفاتر شهرية، ٣٥٠٠ ج.م.'], 'tags' => ['عميل حالي']],
                    ['form' => 'callback', 'days_ago' => 13, 'name' => 'مطعم بيت جدو', 'phone' => '01000000272', 'time_window' => 'afternoon', 'message' => 'عندنا إنذار من الضرائب ومحتاجين حد يتابع.', 'statuses' => ['contacted', 'qualified'], 'tags' => ['عاجل'], 'follow_up_in' => 0],
                    ['form' => 'appointment', 'days_ago' => 7, 'locale' => 'en', 'name' => 'Lina Haddad', 'phone' => '01000000273', 'email' => 'lina@example.com', 'service' => 2, 'appointment' => ['in_days' => 3, 'preference' => 'specific', 'time' => '13:00', 'status' => 'confirmed', 'duration' => 30], 'statuses' => ['contacted']],
                    ['form' => 'callback', 'days_ago' => 2, 'name' => 'مصطفى الجمال', 'phone' => '01000000274', 'time_window' => 'morning'],
                    ['form' => 'contact', 'days_ago' => 1, 'name' => 'نجلاء رأفت', 'email' => 'naglaa@example.com', 'phone' => '01000000275', 'message' => 'محتاجة دراسة جدوى لقرض من البنك الأهلي لمشروع مخبز.', 'service' => 3],
                    ['form' => 'appointment', 'days_ago' => 0, 'name' => 'شركة رواد التقنية', 'phone' => '01000000276', 'service' => 1, 'appointment' => ['in_days' => 3, 'preference' => 'afternoon', 'status' => 'requested']],
                ],
            ]],
        ];
    }
}
