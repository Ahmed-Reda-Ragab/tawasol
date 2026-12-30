<?php

declare(strict_types=1);

namespace Database\Seeders\Demo\Personas;

/**
 * Karim Mansour, a growth and marketing consultant, on three paid months of Pro. Consultant
 * preset on the Modern theme (emerald), with a cover hero, client logos, numbers, a call-back
 * band and a boxed call to action; his leads are mostly consultation and call-back requests.
 */
final class Consultant
{
    /**
     * @return array<string, mixed>
     */
    public static function persona(): array
    {
        return [
            'user' => ['name' => 'Karim Mansour', 'email' => 'karim@tawasol.test', 'locale' => 'ar'],
            'workspace' => 'Karim Mansour Consulting',
            'plan' => ['plan' => 'pro', 'months' => 3, 'paid_days_ago' => 28],

            'profile' => [
                'name' => ['ar' => 'كريم منصور', 'en' => 'Karim Mansour'],
                'headline' => ['ar' => 'مستشار نمو وتسويق للشركات الناشئة', 'en' => 'Growth and marketing consultant for startups'],
                'bio' => [
                    'ar' => "ساعدت أكثر من ٤٠ شركة ناشئة في مصر والسعودية على مضاعفة مبيعاتها.\nأعمل معك على خطة واضحة بالأرقام، ثم أتابع التنفيذ مع فريقك أسبوعًا بأسبوع.",
                    'en' => "I have helped more than 40 startups in Egypt and Saudi Arabia double their sales.\nWe build a clear plan with numbers, then I follow the work with your team week by week.",
                ],
                'location' => ['ar' => 'الشيخ زايد، الجيزة', 'en' => 'Sheikh Zayed, Giza'],
                'public_email' => 'karim@mansour-consulting.test',
                'public_phone' => '01000000142',
                'social_links' => [
                    ['platform' => 'linkedin', 'url' => 'https://www.linkedin.com/in/karim-mansour-demo'],
                    ['platform' => 'x', 'url' => 'https://x.com/karim_mansour_demo'],
                    ['platform' => 'youtube', 'url' => 'https://www.youtube.com/@karim-mansour-demo'],
                ],
                'photo' => 'portrait:31:forest',
            ],

            'experience' => [
                ['role' => ['ar' => 'مستشار مستقل', 'en' => 'Independent consultant'], 'organization' => ['ar' => 'كريم منصور للاستشارات', 'en' => 'Karim Mansour Consulting'], 'location' => ['ar' => 'القاهرة', 'en' => 'Cairo'], 'description' => ['ar' => 'استراتيجيات نمو وتسعير وقنوات بيع للشركات الناشئة.', 'en' => 'Growth, pricing and sales-channel strategy for startups.'], 'start_year' => 2020, 'start_month' => 3, 'is_current' => true],
                ['role' => ['ar' => 'مدير النمو', 'en' => 'Head of growth'], 'organization' => ['ar' => 'تطبيق توصيلة', 'en' => 'Tawseela app'], 'location' => ['ar' => 'الرياض', 'en' => 'Riyadh'], 'description' => ['ar' => 'نمّيت المستخدمين النشطين من ٢٠ ألفًا إلى ٤٠٠ ألف في عامين.', 'en' => 'Grew active users from 20,000 to 400,000 in two years.'], 'start_year' => 2016, 'start_month' => 9, 'end_year' => 2020, 'end_month' => 2],
            ],
            'education' => [
                ['degree' => ['ar' => 'ماجستير إدارة الأعمال', 'en' => 'MBA'], 'institution' => ['ar' => 'الجامعة الأمريكية بالقاهرة', 'en' => 'The American University in Cairo'], 'field' => ['ar' => 'التسويق', 'en' => 'Marketing'], 'start_year' => 2013, 'end_year' => 2015],
            ],
            'skills' => [
                ['name' => ['ar' => 'استراتيجية التسعير', 'en' => 'Pricing strategy'], 'group' => ['ar' => 'الاستراتيجية', 'en' => 'Strategy']],
                ['name' => ['ar' => 'دخول الأسواق', 'en' => 'Go-to-market'], 'group' => ['ar' => 'الاستراتيجية', 'en' => 'Strategy']],
                ['name' => ['ar' => 'التسويق بالأداء', 'en' => 'Performance marketing'], 'group' => ['ar' => 'التسويق', 'en' => 'Marketing']],
                ['name' => ['ar' => 'تحليل البيانات', 'en' => 'Data analysis'], 'group' => ['ar' => 'التحليل', 'en' => 'Analytics']],
                ['name' => ['ar' => 'بناء فرق النمو', 'en' => 'Building growth teams'], 'group' => ['ar' => 'القيادة', 'en' => 'Leadership']],
            ],
            'projects' => [
                ['title' => ['ar' => 'سلة خضار: من ٢٠٠ إلى ٥٠٠ طلب يوميًا', 'en' => 'Salla Khodar: from 200 to 500 orders a day'], 'summary' => ['ar' => 'باقات اشتراك أسبوعية وبرنامج إحالة.', 'en' => 'Weekly subscription boxes and a referral programme.'], 'role' => ['ar' => 'مستشار النمو', 'en' => 'Growth advisor'], 'year' => 2025, 'cover' => 'abstract:42:forest'],
                ['title' => ['ar' => 'منصة: دخول السوق المصري', 'en' => 'Minassa: entering Egypt'], 'summary' => ['ar' => 'خطة إطلاق في ٩٠ يومًا لمنصة سعودية.', 'en' => 'A 90-day launch plan for a Saudi platform.'], 'role' => ['ar' => 'قائد المشروع', 'en' => 'Project lead'], 'year' => 2026, 'cover' => 'abstract:43:navy'],
            ],

            'services' => [
                [
                    'name' => ['ar' => 'جلسة تشخيص النمو', 'en' => 'Growth diagnosis session'],
                    'summary' => ['ar' => 'ساعتان نراجع فيهما أرقامك ونحدد أكبر ٣ فرص.', 'en' => 'Two hours on your numbers to find your three biggest opportunities.'],
                    'description' => ['ar' => 'تخرج بتقرير مكتوب وخطة ٩٠ يومًا.', 'en' => 'You leave with a written report and a 90-day plan.'],
                    'price_type' => 'fixed', 'price_amount' => 4500, 'currency' => 'EGP',
                ],
                [
                    'name' => ['ar' => 'خطة دخول السوق', 'en' => 'Go-to-market plan'],
                    'summary' => ['ar' => 'التسعير، الجمهور، القنوات، والرسائل التسويقية.', 'en' => 'Pricing, audience, channels and messaging.'],
                    'description' => ['ar' => '٤ أسابيع عمل مع فريقك، ودليل تنفيذ تفصيلي.', 'en' => 'Four weeks with your team and a detailed playbook.'],
                    'price_type' => 'starting_at', 'price_amount' => 35000, 'currency' => 'EGP',
                ],
                [
                    'name' => ['ar' => 'مستشار نمو شهري', 'en' => 'Monthly growth advisor'],
                    'summary' => ['ar' => 'اجتماع أسبوعي ومتابعة مستمرة للأرقام.', 'en' => 'A weekly meeting and ongoing work on your numbers.'],
                    'description' => ['ar' => 'لمن يريد شريكًا في النمو بدون تعيين مدير بدوام كامل.', 'en' => 'For founders who want a growth partner without a full-time hire.'],
                    'price_type' => 'on_request', 'currency' => 'EGP',
                ],
            ],

            'websites' => [[
                'name' => 'Karim Mansour Consulting',
                'slug' => 'karim',
                'preset' => 'consultant',
                'theme' => 'modern',
                'locales' => ['ar', 'en'],
                'daily_visits' => 52,
                'style' => ['palette' => 'emerald', 'font_pair' => 'cairo', 'radius' => 'soft', 'header' => 'centered', 'footer' => 'columns'],
                'header_action' => 'consultation',
                'sections' => [
                    'hero' => [
                        'variant' => 'cover',
                        'content' => [
                            'eyebrow' => ['ar' => 'استشارات النمو', 'en' => 'Growth consulting'],
                            'title' => ['ar' => 'ضاعف مبيعاتك بخطة مبنية على أرقامك', 'en' => 'Double your sales with a plan built on your numbers'],
                            'subtitle' => ['ar' => 'أعمل مع مؤسسي الشركات الناشئة على التسعير والقنوات والرسائل التسويقية.', 'en' => 'I work with startup founders on pricing, channels and messaging.'],
                            'button_label' => ['ar' => 'احجز استشارة', 'en' => 'Book a consultation'],
                            'secondary_label' => ['ar' => 'كيف أعمل', 'en' => 'How I work'],
                            'secondary_url' => '#process',
                            'image' => 'img:interior:32:forest',
                            'image_alt' => ['ar' => 'قاعة اجتماعات', 'en' => 'A meeting room'],
                        ],
                    ],
                    'about' => [
                        'variant' => 'image',
                        'content' => [
                            'title' => ['ar' => 'لماذا كريم؟', 'en' => 'Why Karim?'],
                            'body' => [
                                'ar' => '<p>قضيت ١٠ سنوات في قيادة النمو داخل شركات ناشئة، قبل أن أنقل هذه الخبرة لمؤسسين آخرين. لا أبيع لك قوالب جاهزة؛ أبدأ من أرقامك أنت.</p>',
                                'en' => '<p>I spent ten years leading growth inside startups before taking that experience to other founders. I do not sell templates; I start from your own numbers.</p>',
                            ],
                            'checklist' => [
                                ['text' => ['ar' => 'خطط قابلة للقياس', 'en' => 'Plans you can measure']],
                                ['text' => ['ar' => 'خبرة في مصر والخليج', 'en' => 'Experience in Egypt and the Gulf']],
                            ],
                            'image' => 'img:portrait:33:forest',
                            'image_alt' => ['ar' => 'كريم منصور', 'en' => 'Karim Mansour'],
                        ],
                    ],
                    'services' => ['variant' => 'icons', 'content' => ['title' => ['ar' => 'كيف أساعدك', 'en' => 'How I can help'], 'show_prices' => true]],
                    'process' => [
                        'content' => [
                            'title' => ['ar' => 'كيف نعمل معًا', 'en' => 'How we work together'],
                            'items' => [
                                ['icon' => 'search', 'title' => ['ar' => 'التشخيص', 'en' => 'Diagnosis'], 'text' => ['ar' => 'نراجع أرقامك وقنواتك الحالية.', 'en' => 'We review your numbers and current channels.']],
                                ['icon' => 'light-bulb', 'title' => ['ar' => 'الخطة', 'en' => 'Plan'], 'text' => ['ar' => 'نختار الفرص الأعلى أثرًا ونحدد الأهداف.', 'en' => 'We pick the highest-impact bets and set targets.']],
                                ['icon' => 'bolt', 'title' => ['ar' => 'التنفيذ', 'en' => 'Execution'], 'text' => ['ar' => 'تجارب أسبوعية مع فريقك.', 'en' => 'Weekly experiments with your team.']],
                                ['icon' => 'chart', 'title' => ['ar' => 'القياس', 'en' => 'Measurement'], 'text' => ['ar' => 'نقيس، نتعلم، ونكرر ما ينجح.', 'en' => 'We measure, learn and repeat what works.']],
                            ],
                        ],
                    ],
                    'testimonials' => [
                        'variant' => 'cards',
                        'content' => [
                            'title' => ['ar' => 'نتائج يتحدث عنها العملاء', 'en' => 'Results clients talk about'],
                            'items' => [
                                ['quote' => ['ar' => 'في ٣ شهور تضاعفت الطلبات، والأهم أن فريقنا تعلّم كيف يجرّب بنفسه.', 'en' => 'Orders doubled in three months, and our team learned to run experiments on its own.'], 'name' => ['ar' => 'سلمى الحسيني', 'en' => 'Salma El-Hosseiny'], 'role' => ['ar' => 'مؤسِّسة، سَلّة خضار', 'en' => 'Founder, Salla Khodar'], 'photo' => 'img:portrait:34:sand', 'photo_alt' => ['ar' => 'سلمى', 'en' => 'Salma']],
                                ['quote' => ['ar' => 'غيّر كريم طريقة تسعيرنا بالكامل، فارتفع متوسط قيمة الطلب ٣٥٪.', 'en' => 'Karim reworked our pricing and our average order value went up 35%.'], 'name' => ['ar' => 'فهد العتيبي', 'en' => 'Fahd Al-Otaibi'], 'role' => ['ar' => 'الرئيس التنفيذي، مِنصّة', 'en' => 'CEO, Minassa'], 'photo' => 'img:portrait:35:navy', 'photo_alt' => ['ar' => 'فهد', 'en' => 'Fahd']],
                                ['quote' => ['ar' => 'أوضح مستشار عملت معه: أرقام، ومواعيد، ونتائج.', 'en' => 'The clearest advisor I have worked with: numbers, deadlines and results.'], 'name' => ['ar' => 'نور الدين يحيى', 'en' => 'Nour El-Din Yehia'], 'role' => ['ar' => 'مدير تسويق، دوايا', 'en' => 'Marketing lead, Dawaya'], 'photo' => 'img:portrait:36:teal', 'photo_alt' => ['ar' => 'نور الدين', 'en' => 'Nour El-Din']],
                            ],
                        ],
                    ],
                    'faq' => [
                        'content' => [
                            'title' => ['ar' => 'قبل أن نبدأ', 'en' => 'Before we start'],
                            'items' => [
                                ['question' => ['ar' => 'هل تعمل مع الشركات في مرحلة الفكرة؟', 'en' => 'Do you work with idea-stage companies?'], 'answer' => ['ar' => 'أفضّل العمل مع من لديه عملاء بالفعل، حتى لو كانوا قلة.', 'en' => 'I prefer founders who already have customers, even a few.']],
                                ['question' => ['ar' => 'هل الجلسات أونلاين؟', 'en' => 'Are sessions online?'], 'answer' => ['ar' => 'نعم، أو في مكتبك إن كنت في القاهرة الكبرى.', 'en' => 'Yes, or at your office if you are in Greater Cairo.']],
                                ['question' => ['ar' => 'هل توقّع اتفاقية سرية؟', 'en' => 'Will you sign an NDA?'], 'answer' => ['ar' => 'بالتأكيد، قبل أي اطلاع على بياناتك.', 'en' => 'Of course, before I see any of your data.']],
                            ],
                        ],
                    ],
                    'consultation' => [
                        'variant' => 'form',
                        'content' => [
                            'title' => ['ar' => 'اطلب استشارة', 'en' => 'Request a consultation'],
                            'intro' => ['ar' => 'أخبرني عن شركتك وما تريد تحقيقه، وسأرد خلال يومين.', 'en' => 'Tell me about your company and what you want to achieve; I reply within two days.'],
                            'questions' => [
                                ['label' => ['ar' => 'ما حجم إيراداتك الشهرية تقريبًا؟', 'en' => 'Roughly, what is your monthly revenue?'], 'type' => 'choice', 'options' => ['ar' => "أقل من ١٠٠ ألف\n١٠٠ – ٥٠٠ ألف\nأكثر من ٥٠٠ ألف", 'en' => "Under 100k\n100k – 500k\nOver 500k"], 'required' => true],
                            ],
                        ],
                    ],
                ],
                'add' => [
                    [
                        'type' => 'reviews', 'after' => 'testimonials', 'variant' => 'carousel',
                        'content' => ['title' => ['ar' => 'تقييمات العملاء', 'en' => 'Client reviews'], 'intro' => ['ar' => '', 'en' => '']],
                    ],
                    [
                        'type' => 'logos', 'after' => 'hero', 'variant' => 'row',
                        'content' => [
                            'title' => ['ar' => 'عملت مع', 'en' => 'Trusted by'],
                            'items' => [
                                ['image' => 'img:logo:37:forest', 'name' => ['ar' => 'سلة خضار', 'en' => 'Salla Khodar'], 'url' => null],
                                ['image' => 'img:logo:38:navy', 'name' => ['ar' => 'منصة', 'en' => 'Minassa'], 'url' => null],
                                ['image' => 'img:logo:39:teal', 'name' => ['ar' => 'دوايا', 'en' => 'Dawaya'], 'url' => null],
                                ['image' => 'img:logo:40:sunset', 'name' => ['ar' => 'توصيلة', 'en' => 'Tawseela'], 'url' => null],
                                ['image' => 'img:logo:41:plum', 'name' => ['ar' => 'مدرستي', 'en' => 'Madrasati'], 'url' => null],
                            ],
                        ],
                    ],
                    [
                        'type' => 'stats', 'after' => 'about', 'variant' => 'cards', 'tone' => 'alt',
                        'content' => [
                            'title' => ['ar' => 'بالأرقام', 'en' => 'In numbers'],
                            'items' => [
                                ['number' => '40', 'prefix' => ['ar' => '', 'en' => ''], 'suffix' => ['ar' => '+', 'en' => '+'], 'label' => ['ar' => 'شركة ناشئة', 'en' => 'startups']],
                                ['number' => '2.3', 'prefix' => ['ar' => '', 'en' => ''], 'suffix' => ['ar' => 'x', 'en' => 'x'], 'label' => ['ar' => 'متوسط نمو المبيعات', 'en' => 'average sales growth']],
                                ['number' => '10', 'prefix' => ['ar' => '', 'en' => ''], 'suffix' => ['ar' => ' سنوات', 'en' => ' years'], 'label' => ['ar' => 'في قيادة النمو', 'en' => 'leading growth']],
                            ],
                        ],
                    ],
                    [
                        'type' => 'experience', 'after' => 'stats', 'variant' => 'list',
                        'content' => ['title' => ['ar' => 'الخبرة', 'en' => 'Experience'], 'intro' => ['ar' => '', 'en' => '']],
                    ],
                    [
                        'type' => 'skills', 'after' => 'experience', 'variant' => 'chips', 'tone' => 'alt',
                        'content' => ['title' => ['ar' => 'مجالات الخبرة', 'en' => 'Areas of expertise'], 'intro' => ['ar' => '', 'en' => '']],
                    ],
                    [
                        'type' => 'projects', 'after' => 'process', 'variant' => 'list',
                        'content' => ['title' => ['ar' => 'دراسات حالة', 'en' => 'Case studies'], 'intro' => ['ar' => 'نتائج حقيقية مع عملاء حقيقيين.', 'en' => 'Real results with real clients.']],
                    ],
                    [
                        'type' => 'cta', 'after' => 'faq', 'variant' => 'boxed', 'tone' => 'brand',
                        'content' => [
                            'title' => ['ar' => 'جاهز تكبر؟', 'en' => 'Ready to grow?'],
                            'text' => ['ar' => 'ابدأ بجلسة تشخيص واحدة، وقرر بعدها.', 'en' => 'Start with one diagnosis session, then decide.'],
                            'button_label' => ['ar' => 'اطلب استشارة', 'en' => 'Request a consultation'],
                            'button_url' => '#consultation',
                        ],
                    ],
                    [
                        'type' => 'callback', 'after' => 'consultation', 'variant' => 'band', 'tone' => 'inverted',
                        'content' => [
                            'title' => ['ar' => 'تفضّل مكالمة سريعة؟', 'en' => 'Prefer a quick call?'],
                            'intro' => ['ar' => 'اترك رقمك وسأتصل بك في الوقت المناسب لك.', 'en' => 'Leave your number and I will call you when it suits you.'],
                        ],
                    ],
                ],
                'leads' => [
                    ['form' => 'consultation', 'days_ago' => 27, 'name' => 'سلمى الحسيني', 'phone' => '01000000211', 'email' => 'salma@example.com', 'service' => 0, 'preferred_contact' => 'video', 'preferred_day' => 3, 'time_window' => 'evening', 'message' => 'متجر خضار أونلاين، المبيعات ثابتة من ٦ شهور.', 'questions' => ['ما حجم إيراداتك الشهرية تقريبًا؟' => '١٠٠ – ٥٠٠ ألف'], 'statuses' => ['contacted', 'won'], 'value' => 4500, 'review' => ['rating' => 5, 'name' => 'سلمى', 'body' => 'خرجت من الجلسة بخطة واضحة وأولويات محددة، وبدأت التنفيذ في نفس الأسبوع.'], 'notes' => ['الجلسة يوم الأحد ٧ مساءً على Zoom.', 'طلبت عرضًا لخطة دخول السوق بعد الجلسة.'], 'tags' => ['عميل حالي']],
                    ['form' => 'consultation', 'days_ago' => 22, 'locale' => 'en', 'name' => 'Fahd Al-Otaibi', 'phone' => '+966500000412', 'email' => 'fahd@example.net', 'company' => 'Minassa', 'service' => 1, 'preferred_contact' => 'call', 'preferred_day' => 2, 'time_window' => 'morning', 'message' => 'We are launching in Egypt next quarter and need a go-to-market plan.', 'questions' => ['Roughly, what is your monthly revenue?' => 'Over 500k'], 'statuses' => ['contacted', 'qualified', 'proposal_sent', 'won'], 'value' => 42000, 'review' => ['rating' => 5, 'name' => 'Fahd', 'body' => 'Clear plan, honest advice and a smooth launch in a new market.'], 'notes' => ['Signed for 4 weeks; kickoff on Sunday.'], 'tags' => ['الخليج', 'مهم']],
                    ['form' => 'callback', 'days_ago' => 16, 'name' => 'أحمد ثروت', 'phone' => '01000000212', 'time_window' => 'evening', 'statuses' => ['contacted', 'qualified'], 'notes' => ['شركة تعليم إلكتروني، مهتم بالمستشار الشهري.'], 'follow_up_in' => 2],
                    ['form' => 'consultation', 'days_ago' => 11, 'name' => 'ريهام عبد الله', 'phone' => '01000000213', 'service' => 0, 'preferred_contact' => 'whatsapp', 'time_window' => 'afternoon', 'message' => 'عندنا براند ملابس، والإعلانات بقت مكلفة جدًا.', 'questions' => ['ما حجم إيراداتك الشهرية تقريبًا؟' => 'أقل من ١٠٠ ألف'], 'statuses' => ['contacted', 'lost'], 'lost_reason' => 'غير مناسب الآن، طلبت التواصل بعد رمضان'],
                    ['form' => 'callback', 'days_ago' => 5, 'locale' => 'en', 'name' => 'Mark Hanna', 'phone' => '01000000214', 'time_window' => 'morning', 'message' => 'Investor intro from Ahmed. Please call before noon.', 'statuses' => ['contacted'], 'follow_up_in' => 0, 'tags' => ['مهم']],
                    ['form' => 'contact', 'days_ago' => 2, 'name' => 'منة الله فاروق', 'email' => 'menna@example.com', 'message' => 'هل تقدم ورش عمل لفرق التسويق داخل الشركات؟'],
                    ['form' => 'consultation', 'days_ago' => 0, 'name' => 'طارق سليمان', 'phone' => '01000000215', 'service' => 2, 'preferred_contact' => 'call', 'preferred_day' => 1, 'time_window' => 'morning', 'message' => 'نبحث عن مستشار نمو لمدة ٦ أشهر لتطبيق توصيل أدوية.', 'questions' => ['ما حجم إيراداتك الشهرية تقريبًا؟' => 'أكثر من ٥٠٠ ألف'], 'utm' => ['utm_source' => 'linkedin', 'utm_medium' => 'social']],
                ],
            ]],
        ];
    }
}
