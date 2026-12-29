<?php

declare(strict_types=1);

namespace Database\Seeders\Demo\Personas;

/**
 * NextStack Solutions, a software house in New Cairo, on a year of Business paid in dollars.
 * Three websites: the company site on the Tech theme with every Tech section plus a team,
 * a process, a pricing table, a two-column story and a quote form; an English-only academy
 * site on Modern with a sliding image hero; and a careers site still in draft.
 */
final class TechCompany
{
    /**
     * @return array<string, mixed>
     */
    public static function persona(): array
    {
        $text = static fn (string $ar, string $en): array => ['ar' => $ar, 'en' => $en];

        return [
            'user' => ['name' => 'Hossam Ragab', 'email' => 'nextstack@tawasol.test', 'locale' => 'ar'],
            'workspace' => 'NextStack Solutions',
            'plan' => ['plan' => 'business', 'months' => 12, 'currency' => 'USD', 'paid_days_ago' => 29],

            'profile' => [
                'name' => $text('نكست ستاك للحلول البرمجية', 'NextStack Solutions'),
                'headline' => $text('نبني تطبيقات وأنظمة للشركات في مصر والخليج', 'We build apps and systems for companies in Egypt and the Gulf'),
                'bio' => $text(
                    "شركة برمجيات تأسست في ٢٠١٥، فريقنا ٣٥ مهندسًا ومصممًا.\nنعمل بعقود واضحة ومراحل تسليم أسبوعية.",
                    "A software house founded in 2015, with a team of 35 engineers and designers.\nWe work with clear contracts and weekly deliveries.",
                ),
                'location' => $text('التجمع الخامس، القاهرة الجديدة', 'Fifth Settlement, New Cairo'),
                'public_email' => 'hello@nextstack.test',
                'public_phone' => '01000000145',
                'social_links' => [
                    ['platform' => 'linkedin', 'url' => 'https://www.linkedin.com/company/nextstack-demo'],
                    ['platform' => 'facebook', 'url' => 'https://www.facebook.com/nextstack.demo'],
                    ['platform' => 'github', 'url' => 'https://github.com/nextstack-demo'],
                ],
                'photo' => 'logo:81:navy',
            ],

            'services' => [
                [
                    'name' => $text('تطبيقات الموبايل', 'Mobile apps'),
                    'summary' => $text('تطبيقات iOS وAndroid بتقنية Flutter.', 'iOS and Android apps built with Flutter.'),
                    'description' => $text('من التصميم حتى النشر على المتاجر، مع ٣ أشهر دعم.', 'From design to store release, with three months of support.'),
                    'price_type' => 'starting_at', 'price_amount' => 180000, 'currency' => 'EGP',
                ],
                [
                    'name' => $text('أنظمة الشركات', 'Business systems'),
                    'summary' => $text('أنظمة ERP وCRM مخصصة لطريقة عملك.', 'Custom ERP and CRM systems built around how you work.'),
                    'description' => $text('تحليل، تطوير، تدريب الفريق، وتشغيل على السحابة.', 'Analysis, development, team training and cloud hosting.'),
                    'price_type' => 'starting_at', 'price_amount' => 250000, 'currency' => 'EGP',
                ],
                [
                    'name' => $text('مواقع الشركات', 'Company websites'),
                    'summary' => $text('مواقع سريعة ثنائية اللغة ومهيأة لمحركات البحث.', 'Fast bilingual websites, ready for search engines.'),
                    'description' => $text('حتى ١٠ صفحات، ولوحة تحكم لتعديل المحتوى.', 'Up to ten pages and a dashboard to edit the content.'),
                    'price_type' => 'fixed', 'price_amount' => 45000, 'currency' => 'EGP',
                ],
                [
                    'name' => $text('فريق مخصص', 'Dedicated team'),
                    'summary' => $text('مهندسون يعملون مع فريقك بالساعة.', 'Engineers working with your team by the hour.'),
                    'description' => $text('عقود شهرية مرنة، وتقارير أسبوعية.', 'Flexible monthly contracts and weekly reports.'),
                    'price_type' => 'hourly', 'price_amount' => 950, 'currency' => 'EGP',
                ],
                [
                    'name' => $text('الدعم والصيانة', 'Support and maintenance'),
                    'summary' => $text('مراقبة، تحديثات، وإصلاح الأعطال.', 'Monitoring, updates and bug fixes.'),
                    'description' => $text('باقة شهرية حسب حجم النظام.', 'A monthly package sized to your system.'),
                    'price_type' => 'on_request', 'currency' => 'EGP',
                ],
            ],

            'websites' => [
                [
                    'name' => 'NextStack Solutions',
                    'slug' => 'nextstack',
                    'preset' => 'tech',
                    'locales' => ['ar', 'en'],
                    'daily_visits' => 140,
                    'style' => ['palette' => 'midnight', 'font_pair' => 'readex-plex', 'radius' => 'soft', 'sticky_header' => true, 'footer' => 'columns'],
                    'header_action' => 'service_request',
                    'auto_reply' => [
                        'ar' => 'شكرًا لتواصلك مع نكست ستاك. سيتواصل معك أحد مديري المشروعات خلال ٢٤ ساعة.',
                        'en' => 'Thank you for contacting NextStack. A project manager will get back to you within 24 hours.',
                    ],
                    'sections' => [
                        'hero' => [
                            'content' => [
                                'eyebrow' => $text('شريكك التقني', 'Your technology partner'),
                                'title' => $text('نحوّل فكرتك إلى منتج رقمي يعمل', 'We turn your idea into a digital product that works'),
                                'subtitle' => $text('تطبيقات وأنظمة ومواقع لأكثر من ١٢٠ عميلًا في مصر والخليج.', 'Apps, systems and websites for more than 120 clients in Egypt and the Gulf.'),
                                'button_label' => $text('اطلب عرض سعر', 'Request a quote'),
                                'secondary_label' => $text('أعمالنا', 'Our work'),
                                'secondary_url' => '#portfolio',
                                'image' => 'img:screen:82:navy',
                                'image_alt' => $text('لوحة تحكم نظام', 'A system dashboard'),
                            ],
                        ],
                        'features' => [
                            'content' => [
                                'title' => $text('لماذا نكست ستاك', 'Why NextStack'),
                                'items' => [
                                    ['icon' => 'bolt', 'title' => $text('تسليم أسبوعي', 'Weekly delivery'), 'text' => $text('ترى التقدم كل أسبوع على نسخة تجريبية.', 'You see progress every week on a test build.')],
                                    ['icon' => 'shield', 'title' => $text('أمان أولًا', 'Security first'), 'text' => $text('مراجعة أمنية واختبارات قبل كل إطلاق.', 'Security review and tests before every release.')],
                                    ['icon' => 'users', 'title' => $text('فريق ثابت', 'A stable team'), 'text' => $text('نفس الفريق من البداية للنهاية.', 'The same team from start to finish.')],
                                    ['icon' => 'chat', 'title' => $text('تواصل واضح', 'Clear communication'), 'text' => $text('مدير مشروع واحد يرد عليك دائمًا.', 'One project manager who always answers.')],
                                ],
                            ],
                        ],
                        'about' => [
                            'content' => [
                                'title' => $text('من نحن', 'About us'),
                                'body' => $text('<p>بدأنا في ٢٠١٥ بثلاثة مهندسين في غرفة صغيرة، واليوم نحن ٣٥ شخصًا نبني منتجات يستخدمها أكثر من مليوني شخص.</p>', '<p>We started in 2015 as three engineers in a small room; today we are 35 people building products used by more than two million people.</p>'),
                                'checklist' => [
                                    ['text' => $text('شريك معتمد من AWS', 'AWS partner')],
                                    ['text' => $text('عقود بمراحل ومخرجات واضحة', 'Contracts with clear milestones')],
                                    ['text' => $text('دعم بعد الإطلاق', 'Support after launch')],
                                ],
                                'image' => 'img:interior:83:navy',
                                'image_alt' => $text('مكتب نكست ستاك', 'The NextStack office'),
                            ],
                        ],
                        'services' => ['content' => ['title' => $text('خدماتنا', 'What we do'), 'show_prices' => false]],
                        'stats' => [
                            'content' => [
                                'items' => [
                                    ['number' => '120', 'prefix' => $text('', ''), 'suffix' => $text('+', '+'), 'label' => $text('عميل', 'clients')],
                                    ['number' => '210', 'prefix' => $text('', ''), 'suffix' => $text('', ''), 'label' => $text('مشروع منجز', 'projects delivered')],
                                    ['number' => '35', 'prefix' => $text('', ''), 'suffix' => $text('', ''), 'label' => $text('مهندس ومصمم', 'engineers and designers')],
                                    ['number' => '4.9', 'prefix' => $text('', ''), 'suffix' => $text('/5', '/5'), 'label' => $text('تقييم العملاء', 'client rating')],
                                ],
                            ],
                        ],
                        'portfolio' => [
                            'content' => [
                                'title' => $text('من أعمالنا', 'Selected projects'),
                                'items' => [
                                    ['image' => 'img:screen:84:navy', 'image_alt' => $text('تطبيق توصيل', 'Delivery app'), 'title' => $text('تطبيق وصّلني', 'Wasalny app'), 'category' => $text('تطبيق موبايل', 'Mobile app'), 'text' => $text('تطبيق توصيل يخدم ٤ محافظات.', 'A delivery app serving four governorates.'), 'url' => null],
                                    ['image' => 'img:screen:85:slate', 'image_alt' => $text('نظام مخازن', 'Warehouse system'), 'title' => $text('نظام مخازن الأمل', 'Al-Amal warehouse system'), 'category' => $text('نظام شركات', 'Business system'), 'text' => $text('إدارة ٦ مخازن ومئات الأصناف يوميًا.', 'Runs six warehouses and hundreds of items a day.'), 'url' => null],
                                    ['image' => 'img:screen:86:teal', 'image_alt' => $text('منصة تعليمية', 'Learning platform'), 'title' => $text('منصة درسك', 'Darsak platform'), 'category' => $text('منصة ويب', 'Web platform'), 'text' => $text('فصول مباشرة لـ ٥٠ ألف طالب.', 'Live classes for 50,000 students.'), 'url' => null],
                                    ['image' => 'img:screen:87:ocean', 'image_alt' => $text('موقع شركة عقارات', 'Real estate website'), 'title' => $text('بيوت للتطوير', 'Beyout Developments'), 'category' => $text('موقع', 'Website'), 'text' => $text('موقع ثنائي اللغة مع حجز معاينات.', 'A bilingual site with viewing bookings.'), 'url' => null],
                                ],
                            ],
                        ],
                        'testimonials' => [
                            'content' => [
                                'title' => $text('ماذا يقول عملاؤنا', 'What our clients say'),
                                'items' => [
                                    ['quote' => $text('سلّموا التطبيق قبل الموعد بأسبوعين، والدعم بعد الإطلاق ممتاز.', 'They shipped the app two weeks early, and support after launch is excellent.'), 'name' => $text('م. شريف عزمي', 'Eng. Sherif Azmy'), 'role' => $text('مدير العمليات، وصّلني', 'COO, Wasalny'), 'photo' => 'img:portrait:88:navy', 'photo_alt' => $text('شريف عزمي', 'Sherif Azmy')],
                                    ['quote' => $text('النظام الجديد وفّر علينا ساعات من العمل اليدوي كل يوم.', 'The new system saves us hours of manual work every day.'), 'name' => $text('إيمان رشدي', 'Eman Roshdy'), 'role' => $text('المديرة المالية، الأمل', 'CFO, Al-Amal'), 'photo' => 'img:portrait:89:slate', 'photo_alt' => $text('إيمان رشدي', 'Eman Roshdy')],
                                ],
                            ],
                        ],
                        'logos' => [
                            'variant' => 'grid',
                            'content' => [
                                'title' => $text('يثقون بنا', 'They trust us'),
                                'items' => [
                                    ['image' => 'img:logo:90:navy', 'name' => $text('وصّلني', 'Wasalny'), 'url' => null],
                                    ['image' => 'img:logo:91:teal', 'name' => $text('الأمل', 'Al-Amal'), 'url' => null],
                                    ['image' => 'img:logo:92:sunset', 'name' => $text('درسك', 'Darsak'), 'url' => null],
                                    ['image' => 'img:logo:93:forest', 'name' => $text('بيوت', 'Beyout'), 'url' => null],
                                    ['image' => 'img:logo:94:plum', 'name' => $text('كاش', 'Cashy'), 'url' => null],
                                    ['image' => 'img:logo:95:burgundy', 'name' => $text('طبيبك', 'Tabibak'), 'url' => null],
                                ],
                            ],
                        ],
                        'faq' => [
                            'content' => [
                                'title' => $text('أسئلة شائعة', 'Common questions'),
                                'items' => [
                                    ['question' => $text('كم يستغرق بناء تطبيق؟', 'How long does an app take?'), 'answer' => $text('بين ٣ و٦ أشهر حسب الحجم، ونتفق على المراحل من البداية.', 'Three to six months depending on scope; we agree the milestones up front.')],
                                    ['question' => $text('من يملك الكود؟', 'Who owns the code?'), 'answer' => $text('أنت، بالكامل، من أول يوم.', 'You do, fully, from day one.')],
                                    ['question' => $text('هل تعملون مع شركات خارج مصر؟', 'Do you work with companies outside Egypt?'), 'answer' => $text('نعم، ٤٠٪ من عملائنا في الخليج وأوروبا.', 'Yes, 40% of our clients are in the Gulf and Europe.')],
                                ],
                            ],
                        ],
                        'cta' => [
                            'content' => [
                                'title' => $text('عندك فكرة مشروع؟', 'Have a project in mind?'),
                                'text' => $text('احكِ لنا عنها، ونرسل لك تقديرًا مبدئيًا خلال يومين.', 'Tell us about it and we will send a first estimate within two days.'),
                                'button_label' => $text('اطلب عرض سعر', 'Request a quote'),
                                'button_url' => '#service_request',
                            ],
                        ],
                    ],
                    'add' => [
                        [
                            'type' => 'process', 'after' => 'services', 'variant' => 'cards', 'tone' => 'alt',
                            'content' => [
                                'title' => $text('كيف نعمل', 'How we work'),
                                'items' => [
                                    ['icon' => 'search', 'title' => $text('الاكتشاف', 'Discovery'), 'text' => $text('ورشة عمل لفهم أهدافك ومستخدميك.', 'A workshop to understand your goals and users.')],
                                    ['icon' => 'swatch', 'title' => $text('التصميم', 'Design'), 'text' => $text('نماذج تفاعلية تختبرها قبل البرمجة.', 'Clickable prototypes you test before any code.')],
                                    ['icon' => 'code', 'title' => $text('التطوير', 'Build'), 'text' => $text('دورات أسبوعية ونسخ تجريبية.', 'Weekly sprints and test builds.')],
                                    ['icon' => 'check-circle', 'title' => $text('الإطلاق والدعم', 'Launch and support'), 'text' => $text('نطلق معك ونبقى بجانبك.', 'We launch with you and stay by your side.')],
                                ],
                            ],
                        ],
                        [
                            'type' => 'pricing', 'after' => 'process', 'variant' => 'table',
                            'content' => [
                                'title' => $text('أسعار تبدأ من', 'Starting prices'),
                                'intro' => $text('السعر النهائي بعد ورشة الاكتشاف.', 'The final price comes after the discovery workshop.'),
                                'services' => ['svc:2', 'svc:0', 'svc:1', 'svc:3'],
                                'highlighted' => 'svc:0',
                                'badge' => $text('الأكثر طلبًا', 'Most requested'),
                            ],
                        ],
                        [
                            'type' => 'team', 'after' => 'about', 'variant' => 'grid', 'in_menu' => true,
                            'content' => [
                                'title' => $text('فريق القيادة', 'Leadership team'),
                                'intro' => $text('الناس الذين ستعمل معهم.', 'The people you will work with.'),
                                'items' => [
                                    ['photo' => 'img:portrait:96:navy', 'name' => $text('حسام رجب', 'Hossam Ragab'), 'role' => $text('المؤسس والمدير التنفيذي', 'Founder & CEO'), 'bio' => $text('١٥ عامًا في هندسة البرمجيات.', 'Fifteen years in software engineering.'), 'link' => 'https://www.linkedin.com/in/hossam-ragab-demo'],
                                    ['photo' => 'img:portrait:97:teal', 'name' => $text('دعاء مختار', 'Doaa Mokhtar'), 'role' => $text('مديرة التصميم', 'Head of design'), 'bio' => $text('صممت منتجات لأكثر من ٥٠ شركة.', 'Has designed products for more than 50 companies.'), 'link' => null],
                                    ['photo' => 'img:portrait:98:slate', 'name' => $text('مصطفى عادل', 'Mostafa Adel'), 'role' => $text('المدير التقني', 'CTO'), 'bio' => $text('خبير بنى سحابية وأنظمة موزعة.', 'Cloud architecture and distributed systems.'), 'link' => null],
                                    ['photo' => 'img:portrait:99:sand', 'name' => $text('ياسمين فتحي', 'Yasmine Fathy'), 'role' => $text('مديرة المشروعات', 'Head of delivery'), 'bio' => $text('تضمن أن يصل كل مشروع في موعده.', 'Makes sure every project lands on time.'), 'link' => null],
                                ],
                            ],
                        ],
                        [
                            'type' => 'custom_content', 'after' => 'faq', 'variant' => 'two_columns',
                            'content' => [
                                'title' => $text('نعمل بعقود واضحة', 'Clear contracts'),
                                'body' => $text(
                                    '<p>كل مشروع يبدأ بعقد يحدد المراحل والمخرجات والمواعيد. تدفع على مراحل، ولا تدفع مرحلة قبل أن تستلم ما قبلها.</p><ul><li>ضمان ٩٠ يومًا على الأعطال</li><li>نقل كامل للكود والحسابات</li><li>اتفاقية سرية قبل أي اجتماع</li></ul>',
                                    '<p>Every project starts with a contract that sets the milestones, deliverables and dates. You pay by milestone, and never before you receive the one before it.</p><ul><li>A 90-day warranty on bugs</li><li>Full handover of the code and accounts</li><li>An NDA before any meeting</li></ul>',
                                ),
                                'image' => 'img:interior:100:slate',
                                'image_alt' => $text('اجتماع مع عميل', 'A client meeting'),
                            ],
                        ],
                        [
                            'type' => 'service_request', 'after' => 'cta', 'variant' => 'form', 'in_menu' => true,
                            'content' => [
                                'title' => $text('اطلب عرض سعر', 'Request a quote'),
                                'intro' => $text('كلما زادت التفاصيل، كان التقدير أدق.', 'The more detail you give, the closer our estimate.'),
                                'budgets' => [
                                    ['label' => $text('أقل من ١٠٠ ألف ج.م', 'Under EGP 100k')],
                                    ['label' => $text('١٠٠ – ٣٠٠ ألف ج.م', 'EGP 100k – 300k')],
                                    ['label' => $text('أكثر من ٣٠٠ ألف ج.م', 'Over EGP 300k')],
                                ],
                                'questions' => [
                                    ['label' => $text('هل لديك تصميم جاهز؟', 'Do you already have designs?'), 'type' => 'yes_no', 'options' => $text('', ''), 'required' => false],
                                    ['label' => $text('المنصات المطلوبة', 'Platforms'), 'type' => 'choice', 'options' => $text("ويب\nموبايل\nويب وموبايل", "Web\nMobile\nWeb and mobile"), 'required' => true],
                                ],
                            ],
                        ],
                    ],
                    'leads' => [
                        ['form' => 'service_request', 'days_ago' => 28, 'name' => 'م. شريف عزمي', 'phone' => '01000000241', 'email' => 'sherif@example.com', 'company' => 'وصّلني', 'service' => 0, 'timeline' => 'month', 'budget' => 'أكثر من ٣٠٠ ألف ج.م', 'message' => 'نسخة ٢ من التطبيق: تتبع مباشر للطلبات ومحفظة للسائقين.', 'questions' => ['هل لديك تصميم جاهز؟' => 'لا', 'المنصات المطلوبة' => 'موبايل'], 'statuses' => ['contacted', 'qualified', 'proposal_sent', 'won'], 'value' => 420000, 'notes' => ['العقد اتوقّع، البداية ١ الشهر.', 'الدفعة الأولى ٣٠٪.'], 'tags' => ['عميل حالي', 'مهم']],
                        ['form' => 'service_request', 'days_ago' => 23, 'locale' => 'en', 'name' => 'Khalid Al-Harbi', 'phone' => '+966500000777', 'email' => 'khalid@example.net', 'company' => 'Harbi Logistics', 'service' => 1, 'timeline' => 'later', 'budget' => 'Over EGP 300k', 'message' => 'We need a fleet and warehouse system for 3 branches in Riyadh and Jeddah.', 'questions' => ['Do you already have designs?' => 'No', 'Platforms' => 'Web and mobile'], 'statuses' => ['contacted', 'qualified', 'proposal_sent'], 'follow_up_in' => 1, 'tags' => ['الخليج', 'مهم'], 'notes' => ['Discovery workshop proposed for next week.']],
                        ['form' => 'contact', 'days_ago' => 20, 'name' => 'رانيا كمال', 'email' => 'rania@example.com', 'phone' => '01000000242', 'message' => 'محتاجين موقع لعيادة أسنان بسيط بسرعة.', 'statuses' => ['contacted', 'lost'], 'lost_reason' => 'اختاروا قالب جاهز أرخص'],
                        ['form' => 'service_request', 'days_ago' => 14, 'name' => 'أحمد البنا', 'phone' => '01000000243', 'email' => 'albanna@example.com', 'company' => 'بيوت للتطوير', 'service' => 2, 'timeline' => 'asap', 'budget' => 'أقل من ١٠٠ ألف ج.م', 'message' => 'موقع لمشروع سكني جديد مع نموذج حجز معاينة.', 'questions' => ['هل لديك تصميم جاهز؟' => 'نعم', 'المنصات المطلوبة' => 'ويب'], 'statuses' => ['contacted', 'won'], 'value' => 45000, 'tags' => ['عميل حالي']],
                        ['form' => 'service_request', 'days_ago' => 9, 'name' => 'نهال إبراهيم', 'phone' => '01000000244', 'service' => 3, 'timeline' => 'month', 'budget' => '١٠٠ – ٣٠٠ ألف ج.م', 'message' => 'نحتاج مطورَي Flutter لمدة ٦ أشهر مع فريقنا.', 'questions' => ['المنصات المطلوبة' => 'موبايل'], 'statuses' => ['contacted', 'qualified'], 'follow_up_in' => 3],
                        ['form' => 'contact', 'days_ago' => 5, 'locale' => 'en', 'name' => 'Peter Schmidt', 'email' => 'peter@example.de', 'company' => 'Brightlane GmbH', 'message' => 'Looking for a nearshore team for a Laravel + Vue product. Can we talk next week?', 'statuses' => ['contacted'], 'tags' => ['أوروبا']],
                        ['form' => 'service_request', 'days_ago' => 2, 'name' => 'محمد سعيد', 'phone' => '01000000245', 'email' => 'msaeed@example.com', 'service' => 1, 'timeline' => 'month', 'budget' => '١٠٠ – ٣٠٠ ألف ج.م', 'message' => 'نظام إدارة لمصنع ملابس: مخازن، إنتاج، ومبيعات.', 'questions' => ['هل لديك تصميم جاهز؟' => 'لا', 'المنصات المطلوبة' => 'ويب'], 'utm' => ['utm_source' => 'google', 'utm_medium' => 'cpc', 'utm_campaign' => 'erp-egypt']],
                        ['form' => 'service_request', 'days_ago' => 0, 'name' => 'سارة الدسوقي', 'phone' => '01000000246', 'service' => 0, 'timeline' => 'asap', 'budget' => 'أقل من ١٠٠ ألف ج.م', 'message' => 'تطبيق لحجز ملاعب الكرة في المنصورة.', 'questions' => ['المنصات المطلوبة' => 'موبايل']],
                        ['form' => 'contact', 'days_ago' => 7, 'name' => 'xXx', 'email' => 'bot@example.net', 'message' => 'http://spam.example.net cheap backlinks', 'spam' => 'spam', 'spam_reason' => 'too_fast'],
                    ],
                ],
                [
                    'name' => 'NextStack Academy',
                    'slug' => 'nextstack-academy',
                    'preset' => 'blank',
                    'theme' => 'modern',
                    'locales' => ['en'],
                    'daily_visits' => 30,
                    'style' => ['palette' => 'lavender', 'font_pair' => 'plex', 'radius' => 'round', 'buttons' => 'pill'],
                    'sections' => [
                        'contact' => [
                            'content' => [
                                'title' => $text('سجّل اهتمامك', 'Register your interest'),
                                'intro' => $text('نرسل لك موعد الدفعة القادمة.', 'We will send you the date of the next cohort.'),
                            ],
                        ],
                    ],
                    'add' => [
                        [
                            'type' => 'hero_slider', 'after' => 'hero', 'variant' => 'slide',
                            'content' => [
                                'autoplay' => false,
                                'slides' => [
                                    ['image' => 'img:screen:101:plum', 'image_alt' => $text('', 'A code editor'), 'eyebrow' => $text('', 'Bootcamp'), 'title' => $text('', 'Become a Laravel developer in 16 weeks'), 'subtitle' => $text('', 'Taught by the engineers who build our client projects.'), 'button_label' => $text('', 'Join the next cohort'), 'button_url' => '#contact'],
                                    ['image' => 'img:interior:102:plum', 'image_alt' => $text('', 'A classroom'), 'eyebrow' => $text('', 'Hybrid'), 'title' => $text('', 'Two evenings online, one Saturday on site'), 'subtitle' => $text('', 'At our New Cairo office.'), 'button_label' => $text('', 'See the schedule'), 'button_url' => '#faq'],
                                ],
                            ],
                        ],
                        [
                            'type' => 'features', 'after' => 'hero_slider', 'variant' => 'icons',
                            'content' => [
                                'title' => $text('', 'What you get'),
                                'items' => [
                                    ['icon' => 'code', 'title' => $text('', 'Real projects'), 'text' => $text('', 'Four projects reviewed by senior engineers.')],
                                    ['icon' => 'users', 'title' => $text('', 'Small groups'), 'text' => $text('', 'Twelve students per cohort at most.')],
                                    ['icon' => 'briefcase', 'title' => $text('', 'Hiring track'), 'text' => $text('', 'The best graduates join NextStack.')],
                                ],
                            ],
                        ],
                        [
                            'type' => 'faq', 'after' => 'features', 'variant' => 'columns', 'tone' => 'alt',
                            'content' => [
                                'title' => $text('', 'Questions'),
                                'items' => [
                                    ['question' => $text('', 'Do I need experience?'), 'answer' => $text('', 'Basic programming in any language is enough.')],
                                    ['question' => $text('', 'How much does it cost?'), 'answer' => $text('', 'EGP 18,000, payable in three instalments.')],
                                    ['question' => $text('', 'Is there a certificate?'), 'answer' => $text('', 'Yes, with your project portfolio.')],
                                    ['question' => $text('', 'When is the next cohort?'), 'answer' => $text('', 'February; registration closes two weeks before.')],
                                ],
                            ],
                        ],
                    ],
                    'remove' => ['hero'],
                    'leads' => [
                        ['form' => 'contact', 'days_ago' => 10, 'locale' => 'en', 'name' => 'Youssef Adel', 'email' => 'youssef.a@example.com', 'phone' => '01000000247', 'message' => 'I finished a CS degree last year. Is the February cohort still open?', 'statuses' => ['contacted'], 'tags' => ['الأكاديمية']],
                        ['form' => 'contact', 'days_ago' => 3, 'locale' => 'en', 'name' => 'Mariam Tarek', 'email' => 'mariam.t@example.com', 'message' => 'Can I pay in instalments?'],
                    ],
                ],
                [
                    'name' => 'NextStack Careers',
                    'slug' => 'nextstack-careers',
                    'preset' => 'tech',
                    'locales' => ['ar'],
                    'publish' => false,
                    'style' => ['palette' => 'graphite'],
                    'sections' => [
                        'hero' => [
                            'content' => [
                                'title' => ['ar' => 'انضم إلى فريق نكست ستاك'],
                                'subtitle' => ['ar' => 'نبحث عن مهندسين ومصممين يحبون بناء منتجات حقيقية.'],
                                'button_label' => ['ar' => 'الوظائف المتاحة'],
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }
}
