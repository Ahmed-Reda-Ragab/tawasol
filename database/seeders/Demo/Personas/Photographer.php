<?php

declare(strict_types=1);

namespace Database\Seeders\Demo\Personas;

/**
 * Laila Hassan, a wedding and product photographer in Alexandria, five days into the Pro trial.
 * Portfolio preset on Modern (sunset): a fading image slider in place of the opening, two
 * galleries (masonry and carousel), numbers, a quote request and a WhatsApp band.
 */
final class Photographer
{
    /**
     * @return array<string, mixed>
     */
    public static function persona(): array
    {
        $caption = static fn (string $ar, string $en): array => ['ar' => $ar, 'en' => $en];

        return [
            'user' => ['name' => 'Laila Hassan', 'email' => 'laila@tawasol.test', 'locale' => 'ar'],
            'workspace' => 'Laila Hassan Photography',
            'plan' => 'trial',

            'profile' => [
                'name' => ['ar' => 'ليلى حسن', 'en' => 'Laila Hassan'],
                'headline' => ['ar' => 'مصوّرة أفراح ومنتجات', 'en' => 'Wedding and product photographer'],
                'bio' => [
                    'ar' => "أصوّر الأفراح والمنتجات في الإسكندرية والساحل الشمالي منذ ٢٠١٦.\nأحب الضوء الطبيعي واللحظات التي لا تتكرر.",
                    'en' => "I have photographed weddings and products in Alexandria and the North Coast since 2016.\nI love natural light and moments that never happen twice.",
                ],
                'location' => ['ar' => 'الإسكندرية، مصر', 'en' => 'Alexandria, Egypt'],
                'public_email' => 'studio@laila-hassan.test',
                'public_phone' => '01000000143',
                'social_links' => [
                    ['platform' => 'instagram', 'url' => 'https://www.instagram.com/laila.hassan.demo'],
                    ['platform' => 'facebook', 'url' => 'https://www.facebook.com/laila.hassan.demo'],
                    ['platform' => 'tiktok', 'url' => 'https://www.tiktok.com/@laila.hassan.demo'],
                ],
                'photo' => 'portrait:51:sunset',
            ],

            'services' => [
                [
                    'name' => ['ar' => 'تصوير فرح كامل', 'en' => 'Full wedding coverage'],
                    'summary' => ['ar' => 'من التجهيز حتى نهاية الحفل، مع ألبوم مطبوع.', 'en' => 'From getting ready to the last dance, with a printed album.'],
                    'description' => ['ar' => '٨ ساعات تصوير، مصوّرتان، و٤٠٠ صورة معدّلة.', 'en' => 'Eight hours, two photographers and 400 edited photos.'],
                    'price_type' => 'starting_at', 'price_amount' => 25000, 'currency' => 'EGP',
                ],
                [
                    'name' => ['ar' => 'جلسة خطوبة', 'en' => 'Engagement session'],
                    'summary' => ['ar' => 'ساعتان في مكان تختارانه.', 'en' => 'Two hours at a place you choose.'],
                    'description' => ['ar' => '٦٠ صورة معدّلة خلال أسبوع.', 'en' => 'Sixty edited photos within a week.'],
                    'price_type' => 'fixed', 'price_amount' => 5500, 'currency' => 'EGP',
                ],
                [
                    'name' => ['ar' => 'تصوير منتجات', 'en' => 'Product photography'],
                    'summary' => ['ar' => 'صور نظيفة لمتجرك الإلكتروني وإعلاناتك.', 'en' => 'Clean photos for your online shop and ads.'],
                    'description' => ['ar' => 'خلفية بيضاء أو مشاهد حياتية، السعر لكل منتج.', 'en' => 'White background or lifestyle scenes, priced per product.'],
                    'price_type' => 'fixed', 'price_amount' => 350, 'currency' => 'EGP',
                ],
            ],

            'websites' => [[
                'name' => 'Laila Hassan Photography',
                'slug' => 'laila',
                'preset' => 'portfolio',
                'locales' => ['ar', 'en'],
                'daily_visits' => 61,
                'style' => ['palette' => 'sunset', 'font_pair' => 'tajawal', 'radius' => 'sharp', 'header' => 'minimal', 'buttons' => 'outline'],
                'header_action' => 'whatsapp',
                'sections' => [
                    'portfolio' => [
                        'variant' => 'list',
                        'content' => [
                            'title' => ['ar' => 'قصص صوّرتها', 'en' => 'Stories I photographed'],
                            'intro' => ['ar' => 'كل فرح قصة مختلفة.', 'en' => 'Every wedding is a different story.'],
                            'items' => [
                                ['image' => 'img:landscape:52:sunset', 'image_alt' => $caption('فرح على البحر', 'A wedding by the sea'), 'title' => $caption('نادين وعلي', 'Nadine & Ali'), 'category' => $caption('فرح', 'Wedding'), 'text' => $caption('فرح على شاطئ العجمي عند الغروب.', 'A sunset wedding on Agami beach.'), 'url' => null],
                                ['image' => 'img:landscape:53:sand', 'image_alt' => $caption('خطوبة في قلعة قايتباي', 'An engagement at Qaitbay Citadel'), 'title' => $caption('مريم ويوسف', 'Mariam & Youssef'), 'category' => $caption('خطوبة', 'Engagement'), 'text' => $caption('جلسة صباحية عند قلعة قايتباي.', 'A morning session at Qaitbay Citadel.'), 'url' => null],
                                ['image' => 'img:abstract:54:rose', 'image_alt' => $caption('منتجات عناية بالبشرة', 'Skincare products'), 'title' => $caption('زيتونة', 'Zaytouna'), 'category' => $caption('منتجات', 'Products'), 'text' => $caption('صور لمتجر منتجات عناية طبيعية.', 'Photos for a natural skincare shop.'), 'url' => null],
                            ],
                        ],
                    ],
                    'about' => [
                        'variant' => 'image',
                        'tone' => 'alt',
                        'content' => [
                            'title' => ['ar' => 'أنا ليلى', 'en' => "I'm Laila"],
                            'body' => ['ar' => '<p>بدأت التصوير بكاميرا والدي القديمة، واليوم صوّرت أكثر من ١٥٠ فرحًا. أعمل بهدوء حتى تنسوا أن هناك كاميرا.</p>', 'en' => '<p>I started with my father\'s old camera; today I have photographed more than 150 weddings. I work quietly, so you forget there is a camera.</p>'],
                            'image' => 'img:portrait:55:sunset',
                            'image_alt' => ['ar' => 'ليلى حسن', 'en' => 'Laila Hassan'],
                        ],
                    ],
                    'testimonials' => [
                        'variant' => 'carousel',
                        'content' => [
                            'title' => ['ar' => 'من العرسان', 'en' => 'From the couples'],
                            'items' => [
                                ['quote' => ['ar' => 'كل مرة نفتح الألبوم نعيش اليوم من جديد.', 'en' => 'Every time we open the album we live the day again.'], 'name' => ['ar' => 'نادين وعلي', 'en' => 'Nadine & Ali'], 'role' => ['ar' => 'فرح ٢٠٢٦', 'en' => 'Wedding 2026'], 'photo' => 'img:portrait:56:rose', 'photo_alt' => ['ar' => 'نادين', 'en' => 'Nadine']],
                                ['quote' => ['ar' => 'ليلى هادئة ومحترفة، والصور طبيعية جدًا.', 'en' => 'Laila is calm and professional, and the photos feel so natural.'], 'name' => ['ar' => 'مريم ويوسف', 'en' => 'Mariam & Youssef'], 'role' => ['ar' => 'جلسة خطوبة', 'en' => 'Engagement session'], 'photo' => 'img:portrait:57:sand', 'photo_alt' => ['ar' => 'مريم', 'en' => 'Mariam']],
                            ],
                        ],
                    ],
                    'contact' => [
                        'content' => [
                            'title' => ['ar' => 'تاريخ فرحكم محجوز؟', 'en' => 'Is your date still free?'],
                            'intro' => ['ar' => 'اكتبوا لي التاريخ والمكان، وأرد خلال ساعات.', 'en' => 'Send me the date and place, and I will reply within hours.'],
                        ],
                    ],
                ],
                'add' => [
                    [
                        'type' => 'hero_slider', 'after' => 'hero', 'variant' => 'fade',
                        'content' => [
                            'autoplay' => true,
                            'slides' => [
                                ['image' => 'img:landscape:58:sunset', 'image_alt' => $caption('عروسان عند الغروب', 'A couple at sunset'), 'eyebrow' => $caption('تصوير أفراح', 'Wedding photography'), 'title' => $caption('لحظاتكم كما عشتموها', 'Your moments, just as you lived them'), 'subtitle' => $caption('الإسكندرية والساحل الشمالي', 'Alexandria and the North Coast'), 'button_label' => $caption('شاهدوا الأعمال', 'See the work'), 'button_url' => '#portfolio'],
                                ['image' => 'img:landscape:59:ocean', 'image_alt' => $caption('البحر في الإسكندرية', 'The sea in Alexandria'), 'eyebrow' => $caption('جلسات خطوبة', 'Engagement sessions'), 'title' => $caption('ضوء طبيعي، وصور لا تُنسى', 'Natural light, unforgettable photos'), 'subtitle' => $caption('ساعتان في المكان الذي تحبونه', 'Two hours wherever you love'), 'button_label' => $caption('احجزوا جلستكم', 'Book your session'), 'button_url' => '#service_request'],
                                ['image' => 'img:abstract:60:rose', 'image_alt' => $caption('تصوير منتجات', 'Product photography'), 'eyebrow' => $caption('للمتاجر', 'For shops'), 'title' => $caption('صور منتجات تبيع', 'Product photos that sell'), 'subtitle' => $caption('خلفية بيضاء أو مشاهد حياتية', 'White background or lifestyle scenes'), 'button_label' => $caption('اطلبوا عرض سعر', 'Get a quote'), 'button_url' => '#service_request'],
                            ],
                        ],
                    ],
                    [
                        'type' => 'gallery', 'after' => 'portfolio', 'variant' => 'masonry', 'in_menu' => true,
                        'content' => [
                            'title' => ['ar' => 'من الأفراح', 'en' => 'From the weddings'],
                            'items' => [
                                ['image' => 'img:landscape:61:sunset', 'caption' => $caption('الزفّة', 'The zaffa'), 'alt' => $caption('زفّة العروسين', 'The couple\'s zaffa')],
                                ['image' => 'img:portrait:62:rose', 'caption' => $caption('قبل الحفل', 'Before the party'), 'alt' => $caption('العروس قبل الحفل', 'The bride before the party')],
                                ['image' => 'img:landscape:63:sand', 'caption' => $caption('على الشاطئ', 'On the beach'), 'alt' => $caption('العروسان على الشاطئ', 'The couple on the beach')],
                                ['image' => 'img:abstract:64:plum', 'caption' => $caption('التفاصيل', 'The details'), 'alt' => $caption('تفاصيل الزينة', 'Decoration details')],
                                ['image' => 'img:portrait:65:sunset', 'caption' => $caption('الضحكة الأولى', 'The first laugh'), 'alt' => $caption('العريس يضحك', 'The groom laughing')],
                                ['image' => 'img:landscape:66:ocean', 'caption' => $caption('الغروب', 'Sunset'), 'alt' => $caption('غروب على البحر', 'A sunset over the sea')],
                                ['image' => 'img:landscape:67:forest', 'caption' => $caption('حديقة أنطونيادس', 'Antoniadis Garden'), 'alt' => $caption('جلسة في الحديقة', 'A session in the garden')],
                            ],
                        ],
                    ],
                    [
                        'type' => 'gallery', 'after' => 'gallery', 'variant' => 'carousel', 'tone' => 'inverted',
                        'content' => [
                            'title' => ['ar' => 'تصوير منتجات', 'en' => 'Product work'],
                            'intro' => ['ar' => 'صور لمتاجر إلكترونية محلية.', 'en' => 'Photos for local online shops.'],
                            'items' => [
                                ['image' => 'img:abstract:68:rose', 'caption' => $caption('عناية بالبشرة', 'Skincare'), 'alt' => $caption('زجاجات عناية', 'Skincare bottles')],
                                ['image' => 'img:abstract:69:sand', 'caption' => $caption('قهوة مختصة', 'Specialty coffee'), 'alt' => $caption('أكياس قهوة', 'Coffee bags')],
                                ['image' => 'img:abstract:70:teal', 'caption' => $caption('إكسسوارات', 'Accessories'), 'alt' => $caption('ساعات وإكسسوارات', 'Watches and accessories')],
                                ['image' => 'img:abstract:71:navy', 'caption' => $caption('عطور', 'Perfumes'), 'alt' => $caption('زجاجات عطر', 'Perfume bottles')],
                            ],
                        ],
                    ],
                    [
                        'type' => 'stats', 'after' => 'about', 'variant' => 'band', 'tone' => 'brand',
                        'content' => [
                            'title' => ['ar' => '', 'en' => ''],
                            'items' => [
                                ['number' => '150', 'prefix' => ['ar' => '', 'en' => ''], 'suffix' => ['ar' => '+', 'en' => '+'], 'label' => ['ar' => 'فرح', 'en' => 'weddings']],
                                ['number' => '60', 'prefix' => ['ar' => '', 'en' => ''], 'suffix' => ['ar' => '+', 'en' => '+'], 'label' => ['ar' => 'متجر', 'en' => 'shops']],
                                ['number' => '10', 'prefix' => ['ar' => '', 'en' => ''], 'suffix' => ['ar' => '', 'en' => ''], 'label' => ['ar' => 'سنوات خبرة', 'en' => 'years']],
                            ],
                        ],
                    ],
                    [
                        'type' => 'service_request', 'after' => 'testimonials', 'variant' => 'form', 'in_menu' => true,
                        'content' => [
                            'title' => ['ar' => 'احجزوا تاريخكم', 'en' => 'Book your date'],
                            'intro' => ['ar' => 'أخبروني بالتفاصيل، وأرسل لكم العرض.', 'en' => 'Tell me the details and I will send you a quote.'],
                            'budgets' => [
                                ['label' => ['ar' => 'أقل من ١٠٬٠٠٠ ج.م', 'en' => 'Under EGP 10,000']],
                                ['label' => ['ar' => '١٠٬٠٠٠ – ٣٠٬٠٠٠ ج.م', 'en' => 'EGP 10,000 – 30,000']],
                                ['label' => ['ar' => 'أكثر من ٣٠٬٠٠٠ ج.م', 'en' => 'Over EGP 30,000']],
                            ],
                            'questions' => [
                                ['label' => ['ar' => 'تاريخ المناسبة', 'en' => 'Date of the event'], 'type' => 'date', 'options' => ['ar' => '', 'en' => ''], 'required' => true],
                                ['label' => ['ar' => 'مكان المناسبة', 'en' => 'Venue'], 'type' => 'short_text', 'options' => ['ar' => '', 'en' => ''], 'required' => false],
                            ],
                        ],
                    ],
                    [
                        'type' => 'whatsapp', 'after' => 'contact', 'variant' => 'band', 'tone' => 'alt',
                        'content' => [
                            'phone' => '01000000143',
                            'title' => ['ar' => 'أسرع رد على واتساب', 'en' => 'Fastest reply on WhatsApp'],
                            'text' => ['ar' => 'ابعتوا تاريخ الفرح وهرد عليكم فورًا.', 'en' => 'Send me your date and I will reply right away.'],
                            'button_label' => ['ar' => 'راسلوني', 'en' => 'Message me'],
                            'message' => ['ar' => 'مرحبًا ليلى، نريد الاستفسار عن تصوير فرح بتاريخ', 'en' => 'Hi Laila, we would like to ask about a wedding on'],
                        ],
                    ],
                ],
                'remove' => ['hero'],
                'leads' => [
                    ['form' => 'service_request', 'days_ago' => 25, 'name' => 'نادين سامي', 'phone' => '01000000221', 'email' => 'nadine@example.com', 'service' => 0, 'timeline' => 'later', 'budget' => '١٠٬٠٠٠ – ٣٠٬٠٠٠ ج.م', 'message' => 'فرحنا في أغسطس على البحر، نحتاج تصوير وفيديو قصير.', 'questions' => ['تاريخ المناسبة' => '2027-08-14', 'مكان المناسبة' => 'فندق في العجمي'], 'statuses' => ['contacted', 'proposal_sent', 'won'], 'value' => 27000, 'notes' => ['تم دفع العربون.'], 'tags' => ['أفراح', 'عميل حالي']],
                    ['form' => 'service_request', 'days_ago' => 18, 'name' => 'شركة زيتونة', 'phone' => '01000000222', 'email' => 'shop@example.org', 'company' => 'Zaytouna', 'service' => 2, 'timeline' => 'asap', 'budget' => 'أقل من ١٠٬٠٠٠ ج.م', 'message' => '٢٠ منتج عناية بخلفية بيضاء.', 'questions' => ['تاريخ المناسبة' => '2026-12-20'], 'statuses' => ['contacted', 'won'], 'value' => 7000, 'tags' => ['منتجات']],
                    ['form' => 'service_request', 'days_ago' => 8, 'locale' => 'en', 'name' => 'Hannah & Omar', 'phone' => '+447700900123', 'email' => 'hannah@example.com', 'service' => 0, 'timeline' => 'later', 'budget' => 'Over EGP 30,000', 'message' => 'Destination wedding in Sahel, about 120 guests.', 'questions' => ['Date of the event' => '2027-06-05', 'Venue' => 'Marassi'], 'statuses' => ['contacted', 'qualified'], 'follow_up_in' => 2, 'tags' => ['أفراح'], 'utm' => ['utm_source' => 'instagram', 'utm_medium' => 'social']],
                    ['form' => 'contact', 'days_ago' => 4, 'name' => 'آية مجدي', 'phone' => '01000000223', 'email' => 'aya@example.com', 'message' => 'هل متاحة يوم ١٥ مارس لجلسة خطوبة؟'],
                    ['form' => 'service_request', 'days_ago' => 1, 'name' => 'محمود الشريف', 'phone' => '01000000224', 'service' => 1, 'timeline' => 'month', 'budget' => 'أقل من ١٠٬٠٠٠ ج.م', 'message' => 'جلسة خطوبة في حديقة المنتزه.', 'questions' => ['تاريخ المناسبة' => '2027-01-22']],
                ],
            ]],
        ];
    }
}
