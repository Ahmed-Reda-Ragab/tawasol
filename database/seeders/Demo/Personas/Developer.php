<?php

declare(strict_types=1);

namespace Database\Seeders\Demo\Personas;

/**
 * Omar Farouk, a senior backend developer looking for his next role, on the Free plan. CV
 * preset on vCard (teal), English first with Arabic: every profile list (experience,
 * education, skills, projects, certifications) on the page, and a CV to download.
 */
final class Developer
{
    /**
     * @return array<string, mixed>
     */
    public static function persona(): array
    {
        return [
            'user' => ['name' => 'Omar Farouk', 'email' => 'omar@tawasol.test', 'locale' => 'en'],
            'workspace' => 'Omar Farouk',
            'plan' => 'free',

            'profile' => [
                'name' => ['ar' => 'عمر فاروق', 'en' => 'Omar Farouk'],
                'headline' => ['ar' => 'مطوّر Backend أول (PHP و Laravel)', 'en' => 'Senior backend developer (PHP & Laravel)'],
                'bio' => [
                    'ar' => "أبني أنظمة دفع ومنصات SaaS تخدم ملايين الطلبات يوميًا.\nأهتم بالكود النظيف والاختبارات، وبنقل الخبرة لفريقي.",
                    'en' => "I build payment systems and SaaS platforms that serve millions of requests a day.\nI care about clean code, good tests and growing the people on my team.",
                ],
                'location' => ['ar' => 'المنصورة، مصر (عن بُعد)', 'en' => 'Mansoura, Egypt (remote)'],
                'public_email' => 'omar@omar-farouk.test',
                'public_phone' => '01000000144',
                'social_links' => [
                    ['platform' => 'github', 'url' => 'https://github.com/omar-farouk-demo'],
                    ['platform' => 'linkedin', 'url' => 'https://www.linkedin.com/in/omar-farouk-demo'],
                    ['platform' => 'website', 'url' => 'https://blog.omar-farouk.test'],
                ],
                'photo' => 'portrait:71:teal',
                'cv' => [
                    'en' => [
                        'title' => 'Omar Farouk - Senior Backend Developer',
                        'lines' => [
                            'Mansoura, Egypt (remote)  |  omar@omar-farouk.test  |  github.com/omar-farouk-demo',
                            '',
                            '# Experience',
                            'Senior Backend Developer, Fawry Pay Labs (2022 - now)',
                            '  Led the move of the payments core to Laravel 11 and queues; p95 latency down 40%.',
                            'Backend Developer, Instabug (2019 - 2022)',
                            '  Built the ingestion API for crash reports, about 3 million events a day.',
                            'Junior PHP Developer, Robusta (2017 - 2019)',
                            '',
                            '# Education',
                            'BSc Computer Engineering, Mansoura University (2012 - 2017)',
                            '',
                            '# Skills',
                            'PHP, Laravel, MySQL, Redis, Docker, AWS, Pest, Vue, system design',
                            '',
                            '# Certifications',
                            'AWS Certified Developer - Associate (2024)',
                            'Laravel Certified Developer (2023)',
                        ],
                    ],
                ],
            ],

            'experience' => [
                ['role' => ['ar' => 'مطوّر Backend أول', 'en' => 'Senior backend developer'], 'organization' => ['ar' => 'فوري باي لابز', 'en' => 'Fawry Pay Labs'], 'location' => ['ar' => 'عن بُعد', 'en' => 'Remote'], 'description' => ['ar' => 'قدت نقل نواة المدفوعات إلى Laravel والطوابير، وخفضنا زمن الاستجابة ٤٠٪.', 'en' => 'Led the move of the payments core to Laravel and queues; p95 latency down 40%.'], 'start_year' => 2022, 'start_month' => 2, 'is_current' => true],
                ['role' => ['ar' => 'مطوّر Backend', 'en' => 'Backend developer'], 'organization' => ['ar' => 'إنستابج', 'en' => 'Instabug'], 'location' => ['ar' => 'القاهرة', 'en' => 'Cairo'], 'description' => ['ar' => 'بنيت واجهة استقبال تقارير الأعطال، حوالي ٣ ملايين حدث يوميًا.', 'en' => 'Built the crash-report ingestion API, about three million events a day.'], 'start_year' => 2019, 'start_month' => 6, 'end_year' => 2022, 'end_month' => 1],
                ['role' => ['ar' => 'مطوّر PHP مبتدئ', 'en' => 'Junior PHP developer'], 'organization' => ['ar' => 'روبوستا', 'en' => 'Robusta'], 'location' => ['ar' => 'القاهرة', 'en' => 'Cairo'], 'description' => ['ar' => 'مواقع وتطبيقات لعملاء في مصر والخليج.', 'en' => 'Websites and apps for clients in Egypt and the Gulf.'], 'start_year' => 2017, 'start_month' => 8, 'end_year' => 2019, 'end_month' => 5],
            ],
            'education' => [
                ['degree' => ['ar' => 'بكالوريوس هندسة الحاسبات', 'en' => 'BSc Computer Engineering'], 'institution' => ['ar' => 'جامعة المنصورة', 'en' => 'Mansoura University'], 'field' => ['ar' => 'هندسة الحاسبات والنظم', 'en' => 'Computers and systems'], 'description' => ['ar' => 'مشروع التخرج: نظام حجز عيادات.', 'en' => 'Graduation project: a clinic booking system.'], 'start_year' => 2012, 'end_year' => 2017],
            ],
            'skills' => [
                ['name' => ['ar' => 'PHP / Laravel', 'en' => 'PHP / Laravel'], 'group' => ['ar' => 'Backend', 'en' => 'Backend'], 'level' => 5],
                ['name' => ['ar' => 'MySQL و Redis', 'en' => 'MySQL & Redis'], 'group' => ['ar' => 'Backend', 'en' => 'Backend'], 'level' => 4],
                ['name' => ['ar' => 'تصميم الأنظمة', 'en' => 'System design'], 'group' => ['ar' => 'Backend', 'en' => 'Backend'], 'level' => 4],
                ['name' => ['ar' => 'Docker و AWS', 'en' => 'Docker & AWS'], 'group' => ['ar' => 'DevOps', 'en' => 'DevOps'], 'level' => 4],
                ['name' => ['ar' => 'Pest والاختبارات', 'en' => 'Pest & testing'], 'group' => ['ar' => 'الجودة', 'en' => 'Quality'], 'level' => 5],
                ['name' => ['ar' => 'Vue', 'en' => 'Vue'], 'group' => ['ar' => 'Frontend', 'en' => 'Frontend'], 'level' => 3],
            ],
            'projects' => [
                ['title' => ['ar' => 'بوابة دفع للمتاجر الصغيرة', 'en' => 'Payment gateway for small shops'], 'summary' => ['ar' => 'روابط دفع وفواتير لأكثر من ٨٠٠٠ تاجر.', 'en' => 'Payment links and invoices for more than 8,000 merchants.'], 'role' => ['ar' => 'قائد الفريق التقني', 'en' => 'Tech lead'], 'link' => 'https://example.com/pay-links', 'year' => 2025, 'cover' => 'screen:72:teal'],
                ['title' => ['ar' => 'مكتبة Laravel مفتوحة المصدر', 'en' => 'Open-source Laravel package'], 'summary' => ['ar' => 'أداة لتتبع الطوابير، ١٢٠٠ نجمة على GitHub.', 'en' => 'A queue monitoring tool with 1,200 GitHub stars.'], 'role' => ['ar' => 'المؤلف', 'en' => 'Author'], 'link' => 'https://github.com/omar-farouk-demo/queue-watch', 'year' => 2023, 'cover' => 'screen:73:slate'],
                ['title' => ['ar' => 'نظام حجز عيادات', 'en' => 'Clinic booking system'], 'summary' => ['ar' => 'حجز ومتابعة لـ ٣٠ عيادة في الدلتا.', 'en' => 'Booking and follow-up for 30 clinics in the Delta.'], 'role' => ['ar' => 'مطوّر Backend', 'en' => 'Backend developer'], 'link' => null, 'year' => 2021, 'cover' => 'screen:74:forest'],
            ],
            'certifications' => [
                ['name' => ['ar' => 'AWS Certified Developer – Associate', 'en' => 'AWS Certified Developer – Associate'], 'issuer' => ['ar' => 'Amazon Web Services', 'en' => 'Amazon Web Services'], 'issued_year' => 2024, 'issued_month' => 4, 'expiry_year' => 2027, 'expiry_month' => 4, 'credential_url' => 'https://example.com/credential/aws-omar'],
                ['name' => ['ar' => 'Laravel Certified Developer', 'en' => 'Laravel Certified Developer'], 'issuer' => ['ar' => 'Laravel', 'en' => 'Laravel'], 'issued_year' => 2023, 'issued_month' => 10, 'credential_url' => 'https://example.com/credential/laravel-omar'],
            ],

            'websites' => [[
                'name' => 'Omar Farouk',
                'slug' => 'omar',
                'preset' => 'cv',
                'locales' => ['en', 'ar'],
                'daily_visits' => 18,
                'style' => ['palette' => 'teal', 'font_pair' => 'plex', 'radius' => 'soft'],
                'header_action' => 'contact',
                'sections' => [
                    'hero' => [
                        'content' => [
                            'title' => ['ar' => 'عمر فاروق', 'en' => 'Omar Farouk'],
                            'subtitle' => ['ar' => 'مطوّر Backend أول. أبحث عن دور قيادي تقني في شركة منتج.', 'en' => 'Senior backend developer, looking for a tech lead role at a product company.'],
                            'button_label' => ['ar' => 'تواصل معي', 'en' => 'Get in touch'],
                            'show_cv' => true,
                            'show_photo' => true,
                        ],
                    ],
                    'skills' => ['variant' => 'bars'],
                    'certifications' => ['variant' => 'cards'],
                    'contact' => [
                        'content' => [
                            'title' => ['ar' => 'لنعمل معًا', 'en' => "Let's work together"],
                            'intro' => ['ar' => 'لعروض العمل والاستشارات التقنية.', 'en' => 'For job offers and technical consulting.'],
                        ],
                    ],
                ],
                'leads' => [
                    ['form' => 'contact', 'days_ago' => 19, 'locale' => 'en', 'name' => 'Sophie Laurent', 'email' => 'sophie@example.com', 'company' => 'Paylane (Berlin)', 'message' => 'We are hiring a staff backend engineer, remote from Egypt is fine. Open to a chat?', 'statuses' => ['contacted', 'qualified'], 'notes' => ['First call done; tech interview next week.'], 'tags' => ['توظيف'], 'follow_up_in' => 4],
                    ['form' => 'contact', 'days_ago' => 12, 'locale' => 'en', 'name' => 'Ahmed Zaki', 'email' => 'ahmed.z@example.net', 'phone' => '01000000231', 'message' => 'Can you review our Laravel architecture for two days? Paid, of course.', 'statuses' => ['contacted', 'won'], 'value' => 15000, 'tags' => ['استشارة']],
                    ['form' => 'contact', 'days_ago' => 6, 'name' => 'هبة نصر', 'email' => 'heba@example.com', 'message' => 'نحتاج مطوّر لاستكمال مشروع متجر إلكتروني متوقف.', 'statuses' => ['contacted', 'lost'], 'lost_reason' => 'لا يقبل مشروعات حرّة حاليًا'],
                    ['form' => 'contact', 'days_ago' => 1, 'locale' => 'en', 'name' => 'Recruiter at Tabby', 'email' => 'talent@example.org', 'message' => 'Your queue-watch package came up in our team. Would you consider a senior role in Dubai?', 'referrer' => 'https://github.com/'],
                ],
            ]],
        ];
    }
}
