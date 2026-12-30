<?php

declare(strict_types=1);

namespace Database\Seeders\Demo\Personas;

/**
 * Sara Adel, a brand and UI designer in Cairo, on the Free plan (so her site shows the
 * "Made with Tawasol" badge). Freelancer preset on Minimal, grown with a portfolio, pricing,
 * testimonials, an FAQ, a two-step quote request with a custom question and a floating
 * WhatsApp button.
 */
final class Freelancer
{
    /**
     * @return array<string, mixed>
     */
    public static function persona(): array
    {
        return [
            'user' => ['name' => 'Sara Adel', 'email' => 'sara@tawasol.test', 'locale' => 'ar'],
            'workspace' => 'Sara Adel Studio',
            'plan' => 'free',

            'profile' => [
                'name' => ['ar' => 'سارة عادل', 'en' => 'Sara Adel'],
                'headline' => ['ar' => 'مصممة هويات بصرية وواجهات مستخدم', 'en' => 'Brand identity and UI designer'],
                'bio' => [
                    'ar' => "أصمم هويات بصرية ومواقع للمشروعات الصغيرة والشركات الناشئة منذ ٧ سنوات.\nأبدأ دائمًا بفهم جمهورك، ثم أبني شكلًا يُشبهك ويبقى في ذاكرة عملائك.",
                    'en' => "For seven years I have designed brands and websites for small businesses and startups.\nI start with your audience, then build a look that feels like you and stays with your customers.",
                ],
                'location' => ['ar' => 'القاهرة، مصر', 'en' => 'Cairo, Egypt'],
                'public_email' => 'hello@sara-adel.test',
                'public_phone' => '01000000141',
                'social_links' => [
                    ['platform' => 'behance', 'url' => 'https://www.behance.net/sara-adel-demo'],
                    ['platform' => 'dribbble', 'url' => 'https://dribbble.com/sara-adel-demo'],
                    ['platform' => 'instagram', 'url' => 'https://www.instagram.com/sara.adel.demo'],
                    ['platform' => 'linkedin', 'url' => 'https://www.linkedin.com/in/sara-adel-demo'],
                ],
                'photo' => 'portrait:21:rose',
            ],

            'services' => [
                [
                    'name' => ['ar' => 'هوية بصرية كاملة', 'en' => 'Full brand identity'],
                    'summary' => ['ar' => 'شعار، ألوان، خطوط، ودليل استخدام الهوية.', 'en' => 'Logo, colours, type and a brand guide.'],
                    'description' => ['ar' => 'ثلاثة مقترحات للشعار، وجولتا تعديل، وملفات جاهزة للطباعة والسوشيال ميديا.', 'en' => 'Three logo concepts, two rounds of changes, and files ready for print and social media.'],
                    'price_type' => 'fixed', 'price_amount' => 12000, 'currency' => 'EGP',
                ],
                [
                    'name' => ['ar' => 'تصميم واجهة موقع', 'en' => 'Website UI design'],
                    'summary' => ['ar' => 'تصميم صفحات موقعك على Figma، للكمبيوتر والموبايل.', 'en' => 'Your website pages in Figma, for desktop and mobile.'],
                    'description' => ['ar' => 'حتى ٥ صفحات، مع نظام مكوّنات يسهّل على المبرمج التنفيذ.', 'en' => 'Up to five pages, with a component system your developer will thank you for.'],
                    'price_type' => 'starting_at', 'price_amount' => 18000, 'currency' => 'EGP',
                ],
                [
                    'name' => ['ar' => 'باقة السوشيال ميديا', 'en' => 'Social media kit'],
                    'summary' => ['ar' => 'قوالب منشورات وستوريز بهوية مشروعك.', 'en' => 'Post and story templates in your brand.'],
                    'description' => ['ar' => '١٥ قالبًا قابلًا للتعديل على Canva، وغلاف لكل منصة.', 'en' => 'Fifteen editable Canva templates and a cover for every platform.'],
                    'price_type' => 'fixed', 'price_amount' => 6500, 'currency' => 'EGP',
                ],
                [
                    'name' => ['ar' => 'استشارة تصميم', 'en' => 'Design consultation'],
                    'summary' => ['ar' => 'جلسة لمراجعة هويتك أو موقعك الحالي.', 'en' => 'A session to review your current brand or website.'],
                    'description' => ['ar' => 'نراجع معًا ما يعمل وما يحتاج تغييرًا، وتخرج بخطة واضحة.', 'en' => 'We go through what works and what needs to change, and you leave with a clear plan.'],
                    'price_type' => 'hourly', 'price_amount' => 900, 'currency' => 'EGP',
                ],
            ],

            'websites' => [[
                'name' => 'Sara Adel Studio',
                'slug' => 'sara',
                'preset' => 'freelancer',
                'locales' => ['ar', 'en'],
                'daily_visits' => 34,
                'style' => ['palette' => 'plum', 'font_pair' => 'readex', 'radius' => 'round', 'buttons' => 'pill'],
                'header_action' => 'service_request',
                'auto_reply' => [
                    'ar' => 'شكرًا لتواصلك! وصلني طلبك وسأرد عليك خلال يوم عمل.',
                    'en' => 'Thank you for getting in touch! I have your request and will reply within one working day.',
                ],
                'sections' => [
                    'hero' => [
                        'variant' => 'split',
                        'content' => [
                            'eyebrow' => ['ar' => 'متاحة لمشروعات جديدة', 'en' => 'Available for new projects'],
                            'title' => ['ar' => 'هوية تُشبهك، وموقع يبيع لك', 'en' => 'A brand that feels like you, a website that sells for you'],
                            'subtitle' => ['ar' => 'أصمم شعارات وهويات ومواقع للمشروعات الصغيرة والشركات الناشئة في مصر والخليج.', 'en' => 'I design logos, brands and websites for small businesses and startups in Egypt and the Gulf.'],
                            'button_label' => ['ar' => 'اطلب عرض سعر', 'en' => 'Get a quote'],
                            'secondary_label' => ['ar' => 'شاهد أعمالي', 'en' => 'See my work'],
                            'secondary_url' => '#portfolio',
                            'image' => 'img:screen:11:plum',
                            'image_alt' => ['ar' => 'تصميم واجهة موقع لعميل', 'en' => 'A website design for a client'],
                        ],
                    ],
                    'about' => [
                        'variant' => 'image',
                        'tone' => 'alt',
                        'content' => [
                            'title' => ['ar' => 'عن سارة', 'en' => 'About Sara'],
                            'body' => [
                                'ar' => '<p>درست الفنون التطبيقية، وعملت ٤ سنوات في وكالات إعلان قبل أن أستقل. عملت مع أكثر من ٦٠ مشروعًا، من المطاعم والعيادات إلى تطبيقات التقنية المالية.</p>',
                                'en' => '<p>I studied applied arts and spent four years at advertising agencies before going independent. I have worked with more than 60 businesses, from restaurants and clinics to fintech apps.</p>',
                            ],
                            'checklist' => [
                                ['text' => ['ar' => 'تسليم في الموعد، دائمًا', 'en' => 'Always on time']],
                                ['text' => ['ar' => 'ملفات منظمة وجاهزة للاستخدام', 'en' => 'Tidy files, ready to use']],
                                ['text' => ['ar' => 'دعم لمدة شهر بعد التسليم', 'en' => 'A month of support after delivery']],
                            ],
                            'image' => 'img:brand:12:plum',
                            'image_alt' => ['ar' => 'لوحة هوية بصرية', 'en' => 'A brand board'],
                        ],
                    ],
                    'services' => [
                        'content' => [
                            'title' => ['ar' => 'ماذا أقدّم', 'en' => 'What I do'],
                            'intro' => ['ar' => 'أسعار واضحة، وتفاصيل كل خدمة قبل أن نبدأ.', 'en' => 'Clear prices, and every detail agreed before we start.'],
                            'show_prices' => true,
                        ],
                    ],
                    'contact' => [
                        'variant' => 'split',
                        'content' => [
                            'title' => ['ar' => 'لنتحدث عن مشروعك', 'en' => "Let's talk about your project"],
                            'intro' => ['ar' => 'اكتب لي سطرين عن فكرتك، وسأرد عليك خلال يوم عمل.', 'en' => 'Write me a couple of lines about your idea and I will reply within a working day.'],
                        ],
                    ],
                ],
                'add' => [
                    [
                        'type' => 'portfolio', 'after' => 'services', 'variant' => 'grid', 'in_menu' => true,
                        'content' => [
                            'title' => ['ar' => 'أعمال مختارة', 'en' => 'Selected work'],
                            'intro' => ['ar' => 'بعض المشروعات التي استمتعت بالعمل عليها.', 'en' => 'A few projects I loved working on.'],
                            'items' => [
                                ['image' => 'img:brand:13:sunset', 'image_alt' => ['ar' => 'هوية مقهى بُنّ', 'en' => 'Bunn café brand'], 'title' => ['ar' => 'مقهى بُنّ', 'en' => 'Bunn Café'], 'category' => ['ar' => 'هوية بصرية', 'en' => 'Branding'], 'text' => ['ar' => 'هوية دافئة لمقهى في الزمالك، من الشعار إلى الأكواب.', 'en' => 'A warm identity for a Zamalek café, from the logo to the cups.'], 'url' => null],
                                ['image' => 'img:screen:14:teal', 'image_alt' => ['ar' => 'تطبيق محفظة رقمية', 'en' => 'Wallet app screens'], 'title' => ['ar' => 'تطبيق محفظتي', 'en' => 'Mahfazty app'], 'category' => ['ar' => 'واجهات تطبيق', 'en' => 'App UI'], 'text' => ['ar' => 'واجهات بسيطة لتطبيق دفع، اختُبرت مع ٢٠ مستخدمًا.', 'en' => 'Simple screens for a payments app, tested with 20 users.'], 'url' => null],
                                ['image' => 'img:screen:15:forest', 'image_alt' => ['ar' => 'موقع عيادة أسنان', 'en' => 'Dental clinic website'], 'title' => ['ar' => 'عيادة سمايل', 'en' => 'Smile Clinic'], 'category' => ['ar' => 'موقع', 'en' => 'Website'], 'text' => ['ar' => 'موقع يشرح الخدمات ويحجز المواعيد بسهولة.', 'en' => 'A website that explains the treatments and makes booking easy.'], 'url' => null],
                                ['image' => 'img:brand:16:ocean', 'image_alt' => ['ar' => 'هوية شركة شحن', 'en' => 'Shipping company brand'], 'title' => ['ar' => 'نَقلة للشحن', 'en' => 'Naqla Shipping'], 'category' => ['ar' => 'هوية بصرية', 'en' => 'Branding'], 'text' => ['ar' => 'إعادة تصميم هوية شركة شحن ناشئة لتبدو أكثر ثقة.', 'en' => 'A rebrand that made a young shipping company look more trustworthy.'], 'url' => null],
                                ['image' => 'img:screen:17:sand', 'image_alt' => ['ar' => 'متجر إلكتروني للعطور', 'en' => 'Perfume online shop'], 'title' => ['ar' => 'عِطر', 'en' => 'Etr'], 'category' => ['ar' => 'متجر إلكتروني', 'en' => 'Online shop'], 'text' => ['ar' => 'تجربة شراء هادئة وفاخرة لعلامة عطور محلية.', 'en' => 'A calm, premium shopping experience for a local perfume brand.'], 'url' => null],
                                ['image' => 'img:brand:18:burgundy', 'image_alt' => ['ar' => 'هوية مطعم', 'en' => 'Restaurant brand'], 'title' => ['ar' => 'مطعم سِتّي', 'en' => 'Sitti Kitchen'], 'category' => ['ar' => 'هوية بصرية', 'en' => 'Branding'], 'text' => ['ar' => 'هوية مستوحاة من مطبخ الجدّات المصري.', 'en' => "An identity inspired by Egyptian grandmothers' cooking."], 'url' => null],
                            ],
                        ],
                    ],
                    [
                        'type' => 'pricing', 'after' => 'portfolio', 'variant' => 'cards', 'tone' => 'alt',
                        'content' => [
                            'title' => ['ar' => 'باقات واضحة', 'en' => 'Clear packages'],
                            'intro' => ['ar' => 'اختر ما يناسب مرحلة مشروعك.', 'en' => 'Pick what fits where your business is today.'],
                            'badge' => ['ar' => 'الأكثر طلبًا', 'en' => 'Most popular'],
                        ],
                    ],
                    [
                        'type' => 'testimonials', 'after' => 'pricing', 'variant' => 'carousel',
                        'content' => [
                            'title' => ['ar' => 'قالوا عن العمل معي', 'en' => 'What clients say'],
                            'items' => [
                                ['quote' => ['ar' => 'سارة فهمت فكرتنا من أول اجتماع، والهوية الجديدة غيّرت شكل المقهى بالكامل.', 'en' => 'Sara got our idea in the first meeting, and the new brand changed how the café feels.'], 'name' => ['ar' => 'هاني فؤاد', 'en' => 'Hany Fouad'], 'role' => ['ar' => 'صاحب مقهى بُنّ', 'en' => 'Owner, Bunn Café'], 'photo' => 'img:portrait:22:sand', 'photo_alt' => ['ar' => 'هاني فؤاد', 'en' => 'Hany Fouad']],
                                ['quote' => ['ar' => 'التصميمات كانت منظمة جدًا، والمبرمج نفّذها في نصف الوقت المتوقع.', 'en' => 'The designs were so well organized that our developer built them in half the time.'], 'name' => ['ar' => 'ريم الشاذلي', 'en' => 'Reem El-Shazly'], 'role' => ['ar' => 'مديرة منتج، محفظتي', 'en' => 'Product manager, Mahfazty'], 'photo' => 'img:portrait:23:teal', 'photo_alt' => ['ar' => 'ريم الشاذلي', 'en' => 'Reem El-Shazly']],
                                ['quote' => ['ar' => 'ملتزمة ومحترفة، وردودها سريعة حتى بعد التسليم.', 'en' => 'Reliable and professional, and quick to reply even after delivery.'], 'name' => ['ar' => 'د. خالد سمير', 'en' => 'Dr. Khaled Samir'], 'role' => ['ar' => 'عيادة سمايل', 'en' => 'Smile Clinic'], 'photo' => 'img:portrait:24:ocean', 'photo_alt' => ['ar' => 'د. خالد سمير', 'en' => 'Dr. Khaled Samir']],
                            ],
                        ],
                    ],
                    [
                        'type' => 'reviews', 'after' => 'testimonials', 'variant' => 'cards',
                        'content' => ['title' => ['ar' => 'تقييمات العملاء', 'en' => 'Client reviews'], 'intro' => ['ar' => '', 'en' => '']],
                    ],
                    [
                        'type' => 'faq', 'after' => 'reviews', 'variant' => 'accordion', 'tone' => 'alt',
                        'content' => [
                            'title' => ['ar' => 'أسئلة متكررة', 'en' => 'Frequently asked questions'],
                            'items' => [
                                ['question' => ['ar' => 'كم يستغرق تصميم الهوية؟', 'en' => 'How long does a brand identity take?'], 'answer' => ['ar' => 'بين ٣ و٤ أسابيع من أول اجتماع حتى تسليم الملفات النهائية.', 'en' => 'Three to four weeks from our first meeting to the final files.']],
                                ['question' => ['ar' => 'هل أحصل على الملفات المفتوحة؟', 'en' => 'Do I get the source files?'], 'answer' => ['ar' => 'نعم، تحصل على كل ملفات المصدر وحقوق الاستخدام كاملة.', 'en' => 'Yes, you get every source file and full usage rights.']],
                                ['question' => ['ar' => 'كيف يتم الدفع؟', 'en' => 'How do I pay?'], 'answer' => ['ar' => '٥٠٪ عند البدء و٥٠٪ عند التسليم، بالتحويل البنكي أو InstaPay.', 'en' => 'Half when we start and half on delivery, by bank transfer or InstaPay.']],
                                ['question' => ['ar' => 'هل تعملين مع عملاء خارج مصر؟', 'en' => 'Do you work with clients outside Egypt?'], 'answer' => ['ar' => 'نعم، نصف عملائي في الخليج، ونعمل عن بُعد بسهولة.', 'en' => 'Yes, half of my clients are in the Gulf, and remote work is easy.']],
                            ],
                        ],
                    ],
                    [
                        'type' => 'service_request', 'after' => 'faq', 'variant' => 'steps', 'in_menu' => true,
                        'content' => [
                            'title' => ['ar' => 'اطلب عرض سعر', 'en' => 'Request a quote'],
                            'intro' => ['ar' => 'ثلاث خطوات قصيرة، وأرسل لك عرضًا مفصّلًا خلال ٤٨ ساعة.', 'en' => 'Three short steps, and I will send you a detailed quote within 48 hours.'],
                            'budgets' => [
                                ['label' => ['ar' => 'أقل من ١٠٬٠٠٠ ج.م', 'en' => 'Under EGP 10,000']],
                                ['label' => ['ar' => '١٠٬٠٠٠ – ٢٥٬٠٠٠ ج.م', 'en' => 'EGP 10,000 – 25,000']],
                                ['label' => ['ar' => 'أكثر من ٢٥٬٠٠٠ ج.م', 'en' => 'Over EGP 25,000']],
                            ],
                            'questions' => [
                                ['label' => ['ar' => 'هل لديك شعار حالي؟', 'en' => 'Do you have a logo today?'], 'type' => 'yes_no', 'options' => ['ar' => '', 'en' => ''], 'required' => false],
                            ],
                        ],
                    ],
                    [
                        'type' => 'whatsapp', 'after' => 'contact', 'variant' => 'floating',
                        'content' => [
                            'phone' => '01000000141',
                            'title' => ['ar' => 'تحدث معي على واتساب', 'en' => 'Chat with me on WhatsApp'],
                            'text' => ['ar' => 'أسرع طريقة للوصول إليّ.', 'en' => 'The quickest way to reach me.'],
                            'button_label' => ['ar' => 'واتساب', 'en' => 'WhatsApp'],
                            'message' => ['ar' => 'مرحبًا سارة، رأيت موقعك وأريد الاستفسار عن', 'en' => 'Hi Sara, I saw your website and would like to ask about'],
                        ],
                    ],
                ],
                'leads' => [
                    ['form' => 'service_request', 'days_ago' => 34, 'name' => 'هاني فؤاد', 'phone' => '01000000201', 'email' => 'hany@example.com', 'service' => 0, 'timeline' => 'month', 'budget' => '١٠٬٠٠٠ – ٢٥٬٠٠٠ ج.م', 'message' => 'نفتتح مقهى جديدًا في الزمالك الشهر القادم ونحتاج هوية كاملة.', 'questions' => ['هل لديك شعار حالي؟' => 'لا'], 'statuses' => ['contacted', 'proposal_sent', 'won'], 'value' => 12000, 'review' => ['rating' => 5, 'name' => 'هاني فؤاد', 'body' => 'التزام بالمواعيد ومتابعة حتى بعد التسليم. الهوية أعجبت كل زبائن المقهى.'], 'notes' => ['اتفقنا على ٣ مقترحات للشعار، والتسليم بعد ٣ أسابيع.', 'وصل نصف المبلغ بالتحويل.'], 'tags' => ['عميل حالي', 'هوية بصرية'], 'utm' => ['utm_source' => 'instagram', 'utm_medium' => 'social']],
                    ['form' => 'service_request', 'days_ago' => 26, 'locale' => 'en', 'name' => 'Omar Al-Mansoori', 'phone' => '+971500000317', 'email' => 'omar@example.net', 'company' => 'Raha Fintech', 'service' => 1, 'timeline' => 'asap', 'budget' => 'Over EGP 25,000', 'message' => 'We are a Dubai fintech startup and need our onboarding and dashboard screens redesigned.', 'statuses' => ['contacted', 'qualified', 'proposal_sent'], 'notes' => ['Call went well; they want desktop first, mobile in phase two.'], 'tags' => ['مهم', 'الخليج'], 'follow_up_in' => 1, 'utm' => ['utm_source' => 'google', 'utm_medium' => 'organic']],
                    ['form' => 'contact', 'days_ago' => 21, 'name' => 'منى رشاد', 'phone' => '01000000202', 'email' => 'mona.r@example.com', 'message' => 'هل تصممين قوائم طعام مطبوعة؟ عندي مطعم صغير في المعادي.', 'statuses' => ['contacted', 'lost'], 'lost_reason' => 'الميزانية أقل من المطلوب', 'notes' => ['أرسلت لها باقة السوشيال كبديل أرخص.']],
                    ['form' => 'service_request', 'days_ago' => 15, 'name' => 'عمرو الجندي', 'phone' => '01000000203', 'email' => 'amr@example.com', 'service' => 2, 'timeline' => 'month', 'budget' => 'أقل من ١٠٬٠٠٠ ج.م', 'message' => 'نحتاج قوالب منشورات لصفحة جيم جديد.', 'questions' => ['هل لديك شعار حالي؟' => 'نعم'], 'statuses' => ['contacted', 'won'], 'value' => 6500, 'review' => ['rating' => 4, 'name' => 'عمرو', 'body' => 'قوالب عملية وسهلة التعديل، ووفرت علينا وقتًا كبيرًا كل أسبوع.'], 'tags' => ['عميل حالي']],
                    ['form' => 'contact', 'days_ago' => 9, 'locale' => 'en', 'name' => 'Laura Becker', 'email' => 'laura@example.org', 'message' => 'Loved your Smile Clinic project. Do you also do brand guidelines for existing logos?', 'statuses' => ['contacted'], 'follow_up_in' => 0, 'notes' => ['Asked for her current logo files.']],
                    ['form' => 'service_request', 'days_ago' => 6, 'name' => 'شيماء ممدوح', 'phone' => '01000000204', 'service' => 1, 'timeline' => 'later', 'budget' => '١٠٬٠٠٠ – ٢٥٬٠٠٠ ج.م', 'message' => 'متجر ملابس أطفال على إنستجرام ونريد موقعًا بسيطًا.', 'statuses' => ['contacted', 'qualified'], 'tags' => ['متجر إلكتروني'], 'follow_up_in' => 3],
                    ['form' => 'contact', 'days_ago' => 3, 'name' => 'يوسف طارق', 'phone' => '01000000205', 'message' => 'محتاج شعار لشركة مقاولات صغيرة، ممكن نعرف التكلفة؟', 'utm' => ['utm_source' => 'facebook', 'utm_medium' => 'cpc', 'utm_campaign' => 'spring-offer']],
                    ['form' => 'service_request', 'days_ago' => 1, 'name' => 'دينا عبد الحميد', 'phone' => '01000000206', 'email' => 'dina@example.com', 'service' => 0, 'timeline' => 'asap', 'budget' => '١٠٬٠٠٠ – ٢٥٬٠٠٠ ج.م', 'message' => 'عيادة تجميل جديدة في التجمع، الافتتاح بعد شهر ونصف.', 'questions' => ['هل لديك شعار حالي؟' => 'لا']],
                    ['form' => 'contact', 'days_ago' => 0, 'locale' => 'en', 'name' => 'Karim Nabil', 'email' => 'karim.n@example.com', 'message' => 'Hi Sara, are you available for a quick call this week about a rebrand?'],
                    ['form' => 'contact', 'days_ago' => 4, 'name' => 'Best SEO Offer', 'email' => 'promo@example.net', 'message' => 'Cheap followers and SEO packages, reply now!!!', 'spam' => 'spam', 'spam_reason' => 'honeypot'],
                ],
            ]],

            'manual_leads' => [
                ['days_ago' => 12, 'name' => 'نهى صبري', 'phone' => '01000000207', 'service' => 3, 'message' => 'كلمتني بعد ورشة العمل في جامعة القاهرة.', 'statuses' => ['contacted'], 'tags' => ['ورش عمل'], 'follow_up_in' => 5],
            ],
        ];
    }
}
