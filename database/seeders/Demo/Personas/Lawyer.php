<?php

declare(strict_types=1);

namespace Database\Seeders\Demo\Personas;

/**
 * Youssef El-Demerdash, a corporate and family lawyer, on a month of Pro. Lawyer preset on
 * Executive (burgundy), with numbers, the firm's team as a list, a prose page about fees,
 * a consultation card next to the appointment card, and an office with its hours.
 */
final class Lawyer
{
    /**
     * @return array<string, mixed>
     */
    public static function persona(): array
    {
        $text = static fn (string $ar, string $en): array => ['ar' => $ar, 'en' => $en];
        $workdays = ['open' => true, 'opens' => '10:00', 'closes' => '18:00'];

        return [
            'user' => ['name' => 'Youssef El-Demerdash', 'email' => 'youssef@tawasol.test', 'locale' => 'ar'],
            'workspace' => 'الدمرداش للمحاماة',
            'plan' => ['plan' => 'pro', 'months' => 1, 'paid_days_ago' => 21],

            'profile' => [
                'name' => $text('أ. يوسف الدمرداش', 'Youssef El-Demerdash'),
                'headline' => $text('محامٍ بالنقض، قضايا الشركات والأسرة', 'Lawyer before the Court of Cassation, corporate and family law'),
                'bio' => $text(
                    "محامٍ منذ ٢٠٠٥، ومقيد أمام محكمة النقض.\nأمثّل الشركات الصغيرة والمتوسطة، وأتولى قضايا الأسرة بسرية تامة.",
                    "Practising since 2005 and admitted before the Court of Cassation.\nI represent small and medium companies, and handle family cases in full confidence.",
                ),
                'location' => $text('وسط البلد، القاهرة', 'Downtown Cairo'),
                'public_email' => 'office@demerdash-law.test',
                'public_phone' => '01000000149',
                'social_links' => [
                    ['platform' => 'linkedin', 'url' => 'https://www.linkedin.com/in/youssef-demerdash-demo'],
                    ['platform' => 'facebook', 'url' => 'https://www.facebook.com/demerdash.law.demo'],
                ],
                'photo' => 'portrait:121:burgundy',
            ],
            'locations' => [
                [
                    'name' => $text('المكتب الرئيسي', 'Main office'),
                    'address' => $text('٢٥ شارع قصر النيل، الدور السادس، وسط البلد', '25 Kasr El Nil Street, 6th floor, Downtown'),
                    'map_url' => 'https://maps.google.com/?q=Kasr+El+Nil+Street+Cairo',
                    'phone' => '0223900000',
                    'hours' => ['sat' => $workdays, 'sun' => $workdays, 'mon' => $workdays, 'tue' => $workdays, 'wed' => $workdays, 'thu' => ['open' => true, 'opens' => '10:00', 'closes' => '14:00'], 'fri' => ['open' => false]],
                ],
            ],

            'services' => [
                ['name' => $text('تأسيس الشركات', 'Company formation'), 'summary' => $text('اختيار الشكل القانوني، العقود، والسجل التجاري.', 'Legal form, contracts and commercial registration.'), 'description' => $text('نتولى الإجراءات كاملة حتى استلام السجل.', 'We handle everything until the registration is issued.'), 'price_type' => 'hidden', 'currency' => 'EGP'],
                ['name' => $text('صياغة ومراجعة العقود', 'Contract drafting and review'), 'summary' => $text('عقود العمل والشراكة والتوريد والإيجار.', 'Employment, partnership, supply and lease contracts.'), 'description' => $text('مراجعة خلال ٣ أيام عمل.', 'Reviewed within three working days.'), 'price_type' => 'hidden', 'currency' => 'EGP'],
                ['name' => $text('قضايا الأسرة', 'Family law'), 'summary' => $text('الطلاق والحضانة والنفقة، بسرية تامة.', 'Divorce, custody and alimony, in full confidence.'), 'description' => $text('نبدأ بجلسة استشارية لفهم الموقف.', 'We start with a consultation to understand your situation.'), 'price_type' => 'hidden', 'currency' => 'EGP'],
                ['name' => $text('النزاعات التجارية', 'Commercial disputes'), 'summary' => $text('التفاوض والتحكيم والتقاضي.', 'Negotiation, arbitration and litigation.'), 'description' => $text('نحاول التسوية أولًا قبل اللجوء للمحكمة.', 'We try to settle before going to court.'), 'price_type' => 'hidden', 'currency' => 'EGP'],
            ],

            'websites' => [[
                'name' => 'الدمرداش للمحاماة',
                'slug' => 'demerdash',
                'preset' => 'lawyer',
                'locales' => ['ar', 'en'],
                'daily_visits' => 44,
                'style' => ['palette' => 'burgundy', 'font_pair' => 'amiri-plex', 'radius' => 'sharp', 'header' => 'start', 'buttons' => 'solid'],
                'sections' => [
                    'hero' => [
                        'variant' => 'split',
                        'content' => [
                            'eyebrow' => $text('منذ ٢٠٠٥', 'Since 2005'),
                            'title' => $text('حماية قانونية لأعمالك وعائلتك', 'Legal protection for your business and your family'),
                            'subtitle' => $text('استشارات وتمثيل قانوني للشركات والأفراد في القاهرة.', 'Advice and representation for companies and individuals in Cairo.'),
                            'button_label' => $text('احجز موعدًا', 'Book an appointment'),
                            'secondary_label' => $text('مجالات العمل', 'Practice areas'),
                            'secondary_url' => '#services',
                            'image' => 'img:interior:122:burgundy',
                            'image_alt' => $text('مكتب المحاماة', 'The law office'),
                        ],
                    ],
                    'about' => [
                        'content' => [
                            'title' => $text('عن المكتب', 'About the firm'),
                            'body' => $text('<p>مكتب الدمرداش للمحاماة يعمل منذ ٢٠٠٥ مع الشركات الصغيرة والمتوسطة والأفراد. نشرح لك موقفك القانوني بوضوح، ونخبرك بالخيارات وتكلفتها قبل أن نبدأ.</p>', '<p>El-Demerdash Law has worked with small and medium companies and individuals since 2005. We explain your legal position clearly and tell you the options and their cost before we start.</p>'),
                        ],
                    ],
                    'services' => ['content' => ['title' => $text('مجالات العمل', 'Practice areas')]],
                    'process' => [
                        'content' => [
                            'title' => $text('كيف نعمل', 'How we work'),
                            'items' => [
                                ['icon' => 'calendar', 'title' => $text('موعد استشارة', 'Consultation'), 'text' => $text('نستمع لك ونراجع المستندات.', 'We listen and review your documents.')],
                                ['icon' => 'info', 'title' => $text('رأي قانوني', 'Legal opinion'), 'text' => $text('نشرح الخيارات والمخاطر والتكلفة.', 'We explain the options, risks and cost.')],
                                ['icon' => 'shield', 'title' => $text('التمثيل', 'Representation'), 'text' => $text('نتولى القضية ونطلعك على كل جديد.', 'We take the case and keep you informed.')],
                            ],
                        ],
                    ],
                    'faq' => [
                        'content' => [
                            'title' => $text('أسئلة متكررة', 'Common questions'),
                            'items' => [
                                ['question' => $text('هل الاستشارة الأولى مجانية؟', 'Is the first consultation free?'), 'answer' => $text('الاستشارة الأولى مدفوعة، وتُخصم من الأتعاب إذا تولينا القضية.', 'The first consultation is paid, and deducted from the fees if we take the case.')],
                                ['question' => $text('هل يمكن الاستشارة أونلاين؟', 'Can we meet online?'), 'answer' => $text('نعم، عبر مكالمة فيديو للعملاء خارج القاهرة.', 'Yes, by video call for clients outside Cairo.')],
                                ['question' => $text('هل معلوماتي سرية؟', 'Is my information confidential?'), 'answer' => $text('بالكامل، بحكم القانون وأخلاقيات المهنة.', 'Completely, by law and by professional ethics.')],
                            ],
                        ],
                    ],
                    'appointment' => [
                        'content' => [
                            'title' => $text('احجز موعدًا في المكتب', 'Book an office appointment'),
                            'intro' => $text('اختر اليوم المناسب، وسنتصل بك لتأكيد الموعد.', 'Pick a day and we will call you to confirm.'),
                        ],
                    ],
                    'locations' => ['content' => ['title' => $text('المكتب', 'The office')]],
                ],
                'add' => [
                    [
                        'type' => 'stats', 'after' => 'about', 'variant' => 'band', 'tone' => 'inverted',
                        'content' => [
                            'title' => $text('', ''),
                            'items' => [
                                ['number' => '20', 'prefix' => $text('', ''), 'suffix' => $text('', ''), 'label' => $text('عامًا من الخبرة', 'years of practice')],
                                ['number' => '900', 'prefix' => $text('', ''), 'suffix' => $text('+', '+'), 'label' => $text('قضية', 'cases')],
                                ['number' => '150', 'prefix' => $text('', ''), 'suffix' => $text('+', '+'), 'label' => $text('شركة عميلة', 'client companies')],
                            ],
                        ],
                    ],
                    [
                        'type' => 'team', 'after' => 'process', 'variant' => 'list',
                        'content' => [
                            'title' => $text('فريق المكتب', 'Our team'),
                            'items' => [
                                ['photo' => 'img:portrait:123:burgundy', 'name' => $text('أ. يوسف الدمرداش', 'Youssef El-Demerdash'), 'role' => $text('الشريك المؤسس', 'Founding partner'), 'bio' => $text('محامٍ بالنقض، قضايا الشركات.', 'Court of Cassation; corporate law.'), 'link' => null],
                                ['photo' => 'img:portrait:124:sand', 'name' => $text('أ. ريم عثمان', 'Reem Osman'), 'role' => $text('محامية استئناف', 'Appeals lawyer'), 'bio' => $text('قضايا الأسرة والأحوال الشخصية.', 'Family and personal status law.'), 'link' => null],
                                ['photo' => 'img:portrait:125:slate', 'name' => $text('أ. مازن حلمي', 'Mazen Helmy'), 'role' => $text('محامٍ', 'Lawyer'), 'bio' => $text('العقود والملكية الفكرية.', 'Contracts and intellectual property.'), 'link' => null],
                            ],
                        ],
                    ],
                    [
                        'type' => 'custom_content', 'after' => 'faq', 'variant' => 'prose', 'tone' => 'alt',
                        'content' => [
                            'title' => $text('عن الأتعاب', 'About our fees'),
                            'body' => $text(
                                '<p>نحدد الأتعاب كتابيًا قبل البدء، حسب نوع القضية ومراحلها. لا توجد رسوم مخفية، وتحصل على إيصال بكل دفعة.</p><p><strong>طرق الدفع:</strong> نقدًا في المكتب، أو بالتحويل البنكي.</p>',
                                '<p>We agree the fees in writing before we start, based on the type of case and its stages. There are no hidden charges, and you get a receipt for every payment.</p><p><strong>Payment:</strong> cash at the office, or bank transfer.</p>',
                            ),
                        ],
                    ],
                    [
                        'type' => 'consultation', 'after' => 'appointment', 'variant' => 'card',
                        'content' => [
                            'title' => $text('استشارة عن بُعد', 'Remote consultation'),
                            'intro' => $text('لست في القاهرة؟ اطلب استشارة بمكالمة فيديو.', 'Not in Cairo? Ask for a video consultation.'),
                        ],
                    ],
                ],
                'leads' => [
                    ['form' => 'appointment', 'days_ago' => 19, 'name' => 'شركة النيل للتوريدات', 'phone' => '01000000261', 'email' => 'legal@example.com', 'service' => 0, 'message' => 'تأسيس شركة ذات مسؤولية محدودة بثلاثة شركاء.', 'appointment' => ['in_days' => 2, 'preference' => 'morning', 'status' => 'completed', 'start' => '11:00', 'duration' => 60], 'statuses' => ['contacted', 'proposal_sent', 'won'], 'value' => 18000, 'tags' => ['شركات']],
                    ['form' => 'consultation', 'days_ago' => 14, 'locale' => 'en', 'name' => 'Daniel Moore', 'phone' => '+447700900456', 'email' => 'daniel@example.co.uk', 'service' => 1, 'preferred_contact' => 'video', 'time_window' => 'afternoon', 'message' => 'Reviewing a distribution agreement with an Egyptian partner.', 'statuses' => ['contacted', 'won'], 'value' => 7500, 'tags' => ['شركات']],
                    ['form' => 'appointment', 'days_ago' => 8, 'name' => 'سمر الحسيني', 'phone' => '01000000262', 'service' => 2, 'appointment' => ['in_days' => 3, 'preference' => 'afternoon', 'status' => 'completed', 'start' => '15:00', 'duration' => 45], 'statuses' => ['contacted', 'qualified'], 'notes' => ['قضية حضانة، طلبنا صورة الحكم السابق.'], 'tags' => ['أسرة'], 'follow_up_in' => 1],
                    ['form' => 'appointment', 'days_ago' => 2, 'name' => 'هشام عبد العزيز', 'phone' => '01000000263', 'service' => 3, 'appointment' => ['in_days' => 3, 'preference' => 'specific', 'time' => '12:00', 'status' => 'confirmed', 'duration' => 60], 'statuses' => ['contacted']],
                    ['form' => 'consultation', 'days_ago' => 1, 'name' => 'منار يسري', 'phone' => '01000000264', 'service' => 1, 'preferred_contact' => 'call', 'time_window' => 'evening', 'message' => 'عقد إيجار محل تجاري، أريد مراجعته قبل التوقيع.'],
                    ['form' => 'appointment', 'days_ago' => 0, 'name' => 'وليد ناصر', 'phone' => '01000000265', 'service' => 3, 'appointment' => ['in_days' => 2, 'preference' => 'morning', 'status' => 'requested']],
                ],
            ]],
        ];
    }
}
