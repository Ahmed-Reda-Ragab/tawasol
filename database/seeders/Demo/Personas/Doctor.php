<?php

declare(strict_types=1);

namespace Database\Seeders\Demo\Personas;

/**
 * Dr. Mona El-Sherif, a dermatologist with two clinics, on a year of Pro. Doctor preset on
 * Minimal (ocean), in Arabic only, marked as a health website: appointment requests in every
 * state (waiting, confirmed, done, missed, declined), both clinics with their opening hours,
 * and a picture gallery of the clinic.
 */
final class Doctor
{
    /**
     * @return array<string, mixed>
     */
    public static function persona(): array
    {
        $week = static fn (array $open, string $opens, string $closes, ?string $opens2 = null, ?string $closes2 = null): array => array_combine(
            ['sat', 'sun', 'mon', 'tue', 'wed', 'thu', 'fri'],
            array_map(static fn (string $day): array => in_array($day, $open, true)
                ? ['open' => true, 'opens' => $opens, 'closes' => $closes, 'opens_2' => $opens2, 'closes_2' => $closes2]
                : ['open' => false], ['sat', 'sun', 'mon', 'tue', 'wed', 'thu', 'fri']),
        );

        return [
            'user' => ['name' => 'Mona El-Sherif', 'email' => 'dr.mona@tawasol.test', 'locale' => 'ar'],
            'workspace' => 'عيادات د. منى الشريف',
            'plan' => ['plan' => 'pro', 'months' => 12, 'paid_days_ago' => 26],

            'profile' => [
                'name' => ['ar' => 'د. منى الشريف'],
                'headline' => ['ar' => 'استشاري الأمراض الجلدية والتجميل والليزر'],
                'bio' => ['ar' => "دكتوراه الأمراض الجلدية من جامعة عين شمس، وزمالة الأكاديمية الأمريكية للأمراض الجلدية.\nأكثر من ١٥ عامًا في علاج مشكلات البشرة والشعر للكبار والأطفال."],
                'location' => ['ar' => 'مدينة نصر والتجمع الخامس، القاهرة'],
                'public_email' => 'clinic@dr-mona.test',
                'public_phone' => '01000000146',
                'social_links' => [
                    ['platform' => 'facebook', 'url' => 'https://www.facebook.com/dr.mona.demo'],
                    ['platform' => 'instagram', 'url' => 'https://www.instagram.com/dr.mona.demo'],
                    ['platform' => 'youtube', 'url' => 'https://www.youtube.com/@dr-mona-demo'],
                ],
                'photo' => 'portrait:111:ocean',
            ],
            'education' => [
                ['degree' => ['ar' => 'دكتوراه الأمراض الجلدية'], 'institution' => ['ar' => 'جامعة عين شمس'], 'field' => ['ar' => 'الأمراض الجلدية والتناسلية'], 'start_year' => 2010, 'end_year' => 2014],
                ['degree' => ['ar' => 'بكالوريوس الطب والجراحة'], 'institution' => ['ar' => 'جامعة القاهرة'], 'start_year' => 2001, 'end_year' => 2007],
            ],
            'certifications' => [
                ['name' => ['ar' => 'زمالة الأكاديمية الأمريكية للأمراض الجلدية'], 'issuer' => ['ar' => 'AAD'], 'issued_year' => 2016, 'issued_month' => 9],
            ],
            'locations' => [
                [
                    'name' => ['ar' => 'عيادة مدينة نصر'],
                    'address' => ['ar' => '١٢ شارع عباس العقاد، الدور الرابع، مدينة نصر'],
                    'map_url' => 'https://maps.google.com/?q=Abbas+El+Akkad+Nasr+City',
                    'phone' => '01000000147',
                    'hours' => $week(['sat', 'mon', 'wed'], '17:00', '22:00'),
                ],
                [
                    'name' => ['ar' => 'عيادة التجمع الخامس'],
                    'address' => ['ar' => 'مول الحي التجاري، المبنى B، التجمع الخامس'],
                    'map_url' => 'https://maps.google.com/?q=Fifth+Settlement+New+Cairo',
                    'phone' => '01000000148',
                    'hours' => $week(['sun', 'tue', 'thu'], '11:00', '14:00', '18:00', '21:00'),
                ],
            ],

            'services' => [
                ['name' => ['ar' => 'كشف جلدية'], 'summary' => ['ar' => 'تشخيص وعلاج مشكلات الجلد والشعر والأظافر.'], 'description' => ['ar' => 'يشمل متابعة مجانية خلال أسبوعين.'], 'price_type' => 'fixed', 'price_amount' => 600, 'currency' => 'EGP'],
                ['name' => ['ar' => 'علاج حب الشباب وآثاره'], 'summary' => ['ar' => 'خطة علاج كاملة بالأدوية والتقشير والليزر.'], 'description' => ['ar' => 'السعر حسب عدد الجلسات بعد الكشف.'], 'price_type' => 'on_request', 'currency' => 'EGP'],
                ['name' => ['ar' => 'إزالة الشعر بالليزر'], 'summary' => ['ar' => 'أجهزة حديثة مناسبة لكل أنواع البشرة.'], 'description' => ['ar' => 'السعر للجلسة حسب المنطقة.'], 'price_type' => 'starting_at', 'price_amount' => 900, 'currency' => 'EGP'],
                ['name' => ['ar' => 'جلدية الأطفال'], 'summary' => ['ar' => 'الإكزيما والحساسية ومشكلات جلد الأطفال.'], 'description' => ['ar' => 'كشف هادئ ومناسب للأطفال.'], 'price_type' => 'fixed', 'price_amount' => 600, 'currency' => 'EGP'],
            ],

            'websites' => [[
                'name' => 'د. منى الشريف',
                'slug' => 'dr-mona',
                'preset' => 'doctor',
                'locales' => ['ar'],
                'daily_visits' => 95,
                'style' => ['palette' => 'ocean', 'font_pair' => 'tajawal', 'radius' => 'round', 'sticky_header' => true],
                'auto_reply' => [
                    'ar' => 'وصل طلب الحجز. ستتصل بك العيادة لتأكيد الموعد خلال ساعات العمل.',
                ],
                'sections' => [
                    'hero' => [
                        'content' => [
                            'eyebrow' => ['ar' => 'استشاري الجلدية والليزر'],
                            'title' => ['ar' => 'بشرة صحية، بخطة علاج تناسبك'],
                            'subtitle' => ['ar' => 'عيادتان في مدينة نصر والتجمع الخامس، واحجز موعدك في دقيقة.'],
                            'button_label' => ['ar' => 'احجز موعدك'],
                            'secondary_label' => ['ar' => 'العيادات ومواعيد العمل'],
                            'secondary_url' => '#locations',
                            'show_photo' => true,
                        ],
                    ],
                    'about' => [
                        'content' => [
                            'title' => ['ar' => 'عن الدكتورة'],
                            'body' => ['ar' => '<p>د. منى الشريف استشاري الأمراض الجلدية والتجميل والليزر، ودكتوراه من جامعة عين شمس. تؤمن بأن كل بشرة مختلفة، لذلك تبدأ كل خطة علاج بكشف دقيق وشرح واضح للخيارات.</p>'],
                            'checklist' => [
                                ['text' => ['ar' => 'أجهزة ليزر حديثة ومعتمدة']],
                                ['text' => ['ar' => 'تعقيم كامل بعد كل جلسة']],
                                ['text' => ['ar' => 'متابعة عبر واتساب بعد الكشف']],
                            ],
                        ],
                    ],
                    'services' => ['content' => ['title' => ['ar' => 'الخدمات'], 'show_prices' => true]],
                    'appointment' => [
                        'content' => [
                            'title' => ['ar' => 'احجز موعدك'],
                            'intro' => ['ar' => 'اختر اليوم والفترة المناسبة، وستتصل بك العيادة لتأكيد الموعد.'],
                        ],
                    ],
                    'locations' => ['content' => ['title' => ['ar' => 'العيادات ومواعيد العمل']]],
                    'faq' => [
                        'content' => [
                            'title' => ['ar' => 'أسئلة المرضى'],
                            'items' => [
                                ['question' => ['ar' => 'هل الكشف بالحجز فقط؟'], 'answer' => ['ar' => 'نعم، لتقليل وقت الانتظار. احجز من الموقع أو بالتليفون.']],
                                ['question' => ['ar' => 'هل يوجد كشف أونلاين؟'], 'answer' => ['ar' => 'متابعة فقط للمرضى الذين سبق لهم الكشف في العيادة.']],
                                ['question' => ['ar' => 'كم جلسة ليزر أحتاج؟'], 'answer' => ['ar' => 'بين ٦ و٨ جلسات في المتوسط، ويتحدد العدد بعد الكشف.']],
                                ['question' => ['ar' => 'هل تقبلون التأمين الطبي؟'], 'answer' => ['ar' => 'نتعامل مع عدد من شركات التأمين، اسأل العيادة عند الحجز.']],
                            ],
                        ],
                    ],
                ],
                'add' => [
                    [
                        'type' => 'education', 'after' => 'about', 'variant' => 'list',
                        'content' => ['title' => ['ar' => 'المؤهلات'], 'intro' => ['ar' => '']],
                    ],
                    [
                        'type' => 'certifications', 'after' => 'education', 'variant' => 'list',
                        'content' => ['title' => ['ar' => 'الزمالات والشهادات'], 'intro' => ['ar' => '']],
                    ],
                    [
                        'type' => 'gallery', 'after' => 'services', 'variant' => 'grid',
                        'content' => [
                            'title' => ['ar' => 'داخل العيادة'],
                            'items' => [
                                ['image' => 'img:interior:112:ocean', 'caption' => ['ar' => 'الاستقبال'], 'alt' => ['ar' => 'منطقة الاستقبال']],
                                ['image' => 'img:interior:113:teal', 'caption' => ['ar' => 'غرفة الكشف'], 'alt' => ['ar' => 'غرفة الكشف']],
                                ['image' => 'img:interior:114:slate', 'caption' => ['ar' => 'غرفة الليزر'], 'alt' => ['ar' => 'جهاز الليزر']],
                                ['image' => 'img:interior:115:sand', 'caption' => ['ar' => 'غرفة الانتظار'], 'alt' => ['ar' => 'غرفة الانتظار']],
                            ],
                        ],
                    ],
                ],
                'leads' => [
                    ['form' => 'appointment', 'days_ago' => 24, 'name' => 'إيمان صلاح', 'phone' => '01000000251', 'service' => 0, 'appointment' => ['in_days' => 2, 'preference' => 'evening', 'status' => 'completed', 'start' => '18:30', 'duration' => 20], 'statuses' => ['contacted', 'won'], 'value' => 600],
                    ['form' => 'appointment', 'days_ago' => 20, 'name' => 'حسن مرسي', 'phone' => '01000000252', 'service' => 2, 'appointment' => ['in_days' => 3, 'preference' => 'afternoon', 'status' => 'completed', 'start' => '12:00', 'duration' => 45], 'statuses' => ['contacted', 'won'], 'value' => 900, 'tags' => ['ليزر']],
                    ['form' => 'appointment', 'days_ago' => 15, 'name' => 'ندى عمرو', 'phone' => '01000000253', 'email' => 'nada@example.com', 'service' => 1, 'appointment' => ['in_days' => 2, 'preference' => 'specific', 'time' => '19:00', 'status' => 'no_show', 'duration' => 20], 'statuses' => ['contacted']],
                    ['form' => 'appointment', 'days_ago' => 12, 'name' => 'أم يوسف', 'phone' => '01000000254', 'service' => 3, 'appointment' => ['in_days' => 1, 'preference' => 'morning', 'status' => 'declined'], 'notes' => ['اليوم المطلوب إجازة، اتصلنا بها لاختيار يوم آخر.']],
                    ['form' => 'appointment', 'days_ago' => 6, 'name' => 'مي الشامي', 'phone' => '01000000255', 'service' => 0, 'appointment' => ['in_days' => 2, 'preference' => 'evening', 'status' => 'completed', 'start' => '20:00', 'duration' => 20], 'statuses' => ['contacted', 'won'], 'value' => 600],
                    ['form' => 'appointment', 'days_ago' => 3, 'name' => 'كريم الدالي', 'phone' => '01000000256', 'service' => 2, 'appointment' => ['in_days' => 4, 'preference' => 'specific', 'time' => '12:30', 'status' => 'confirmed', 'duration' => 45], 'statuses' => ['contacted'], 'tags' => ['ليزر']],
                    ['form' => 'appointment', 'days_ago' => 2, 'name' => 'سلوى عبد الرحمن', 'phone' => '01000000257', 'service' => 0, 'appointment' => ['in_days' => 3, 'preference' => 'evening', 'status' => 'confirmed', 'start' => '18:00', 'duration' => 20]],
                    ['form' => 'appointment', 'days_ago' => 1, 'name' => 'آدم وائل', 'phone' => '01000000258', 'service' => 3, 'appointment' => ['in_days' => 3, 'preference' => 'afternoon', 'status' => 'requested']],
                    ['form' => 'appointment', 'days_ago' => 0, 'name' => 'رحاب فوزي', 'phone' => '01000000259', 'service' => 2, 'appointment' => ['in_days' => 2, 'preference' => 'morning', 'status' => 'requested']],
                    ['form' => 'contact', 'days_ago' => 9, 'name' => 'علاء حمدي', 'phone' => '01000000260', 'email' => 'alaa@example.com', 'message' => 'هل العيادة تتعامل مع تأمين شركة مصر للتأمين؟', 'statuses' => ['contacted', 'qualified']],
                ],
            ]],
        ];
    }
}
