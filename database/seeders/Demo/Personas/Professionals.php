<?php

declare(strict_types=1);

namespace Database\Seeders\Demo\Personas;

/**
 * Seven short accounts on the Free plan, so design, development and photography each have
 * enough professionals in the directory to request a quote from (config/directory.php asks for
 * three). Their places and "works online" differ, to try the filters too.
 */
final class Professionals
{
    /**
     * @return list<array<string, mixed>>
     */
    public static function personas(): array
    {
        return [
            self::persona(
                key: 'hana',
                name: ['ar' => 'هنا شريف', 'en' => 'Hana Sherif'],
                headline: ['ar' => 'مصممة شعارات وهويات', 'en' => 'Logo and brand designer'],
                bio: ['ar' => 'أصمم شعارات بسيطة تعيش طويلًا للمتاجر والمطاعم المحلية.', 'en' => 'I design simple, lasting logos for local shops and restaurants.'],
                city: ['ar' => 'الجيزة، مصر', 'en' => 'Giza, Egypt'],
                services: [
                    [['ar' => 'تصميم شعار', 'en' => 'Logo design'], ['ar' => 'ثلاثة مقترحات وجولتا تعديل.', 'en' => 'Three concepts and two rounds of changes.'], 4500],
                    [['ar' => 'دليل هوية', 'en' => 'Brand guide'], ['ar' => 'ألوان وخطوط وقواعد استخدام.', 'en' => 'Colours, type and rules of use.'], 7000],
                ],
                directory: ['design', 'giza', true],
                phone: '01000000151',
                palette: 'rose',
            ),
            self::persona(
                key: 'tarek',
                name: ['ar' => 'طارق منصور', 'en' => 'Tarek Mansour'],
                headline: ['ar' => 'مصمم واجهات وتطبيقات', 'en' => 'UI and app designer'],
                bio: ['ar' => 'أحوّل الأفكار المعقدة إلى شاشات واضحة وسهلة الاستخدام.', 'en' => 'I turn complicated ideas into clear screens that are easy to use.'],
                city: ['ar' => 'الإسكندرية، مصر', 'en' => 'Alexandria, Egypt'],
                services: [
                    [['ar' => 'تصميم تطبيق موبايل', 'en' => 'Mobile app design'], ['ar' => 'حتى ١٥ شاشة على Figma.', 'en' => 'Up to 15 screens in Figma.'], 22000],
                    [['ar' => 'مراجعة تجربة المستخدم', 'en' => 'UX review'], ['ar' => 'تقرير بالمشكلات وحلولها.', 'en' => 'A report of the problems and how to fix them.'], 5000],
                ],
                directory: ['design', 'alexandria', true],
                phone: '01000000152',
                palette: 'navy',
            ),
            self::persona(
                key: 'salma',
                name: ['ar' => 'سلمى رؤوف', 'en' => 'Salma Raouf'],
                headline: ['ar' => 'مصممة مطبوعات وتغليف', 'en' => 'Print and packaging designer'],
                bio: ['ar' => 'أصمم عبوات ومطبوعات، وأتابع الطباعة بنفسي حتى التسليم.', 'en' => 'I design packaging and print, and follow the printing myself until delivery.'],
                city: ['ar' => 'القاهرة، مصر', 'en' => 'Cairo, Egypt'],
                services: [
                    [['ar' => 'تصميم عبوة منتج', 'en' => 'Product packaging'], ['ar' => 'تصميم جاهز للطباعة مع نموذج.', 'en' => 'A print-ready design with a mock-up.'], 8500],
                    [['ar' => 'كتالوج منتجات', 'en' => 'Product catalogue'], ['ar' => 'حتى ٢٤ صفحة.', 'en' => 'Up to 24 pages.'], 9500],
                ],
                directory: ['design', 'cairo', false],
                phone: '01000000153',
                palette: 'forest',
            ),
            self::persona(
                key: 'mostafa',
                name: ['ar' => 'مصطفى جلال', 'en' => 'Mostafa Galal'],
                headline: ['ar' => 'مطوّر متاجر إلكترونية', 'en' => 'Online shop developer'],
                bio: ['ar' => 'أبني متاجر سريعة مرتبطة بالدفع والشحن في مصر.', 'en' => 'I build fast online shops connected to payment and shipping in Egypt.'],
                city: ['ar' => 'القاهرة، مصر', 'en' => 'Cairo, Egypt'],
                services: [
                    [['ar' => 'متجر إلكتروني', 'en' => 'Online shop'], ['ar' => 'متجر كامل مع الدفع والشحن.', 'en' => 'A full shop with payment and shipping.'], 30000],
                    [['ar' => 'صيانة شهرية', 'en' => 'Monthly maintenance'], ['ar' => 'تحديثات ونسخ احتياطية ودعم.', 'en' => 'Updates, backups and support.'], 3000],
                ],
                directory: ['development', 'cairo', true],
                phone: '01000000154',
                palette: 'ocean',
            ),
            self::persona(
                key: 'yara',
                name: ['ar' => 'يارا سمير', 'en' => 'Yara Samir'],
                headline: ['ar' => 'مطوّرة تطبيقات موبايل', 'en' => 'Mobile app developer'],
                bio: ['ar' => 'أطوّر تطبيقات أندرويد و iOS من نسخة واحدة، وأنشرها على المتاجر.', 'en' => 'I build Android and iOS apps from one codebase and publish them to the stores.'],
                city: ['ar' => 'المنصورة، مصر', 'en' => 'Mansoura, Egypt'],
                services: [
                    [['ar' => 'تطبيق موبايل', 'en' => 'Mobile app'], ['ar' => 'نسخة أولى جاهزة للنشر.', 'en' => 'A first version, ready to publish.'], 45000],
                    [['ar' => 'إصلاح تطبيق قائم', 'en' => 'Fix an existing app'], ['ar' => 'فحص الأعطال وحلها.', 'en' => 'Finding the faults and fixing them.'], 6000],
                ],
                directory: ['development', 'dakahlia', true],
                phone: '01000000155',
                palette: 'plum',
            ),
            self::persona(
                key: 'adham',
                name: ['ar' => 'أدهم فوزي', 'en' => 'Adham Fawzy'],
                headline: ['ar' => 'مصوّر منتجات وطعام', 'en' => 'Product and food photographer'],
                bio: ['ar' => 'أصوّر المنتجات والأطباق للمتاجر والمطاعم في استوديو مجهّز.', 'en' => 'I photograph products and dishes for shops and restaurants in a full studio.'],
                city: ['ar' => 'القاهرة، مصر', 'en' => 'Cairo, Egypt'],
                services: [
                    [['ar' => 'تصوير منتجات', 'en' => 'Product photography'], ['ar' => 'حتى ٢٠ منتجًا في اليوم.', 'en' => 'Up to 20 products a day.'], 4000],
                    [['ar' => 'تصوير قائمة طعام', 'en' => 'Menu photography'], ['ar' => 'صور لكل أطباق القائمة.', 'en' => 'Photos of every dish on the menu.'], 6500],
                ],
                directory: ['photography', 'cairo', false],
                phone: '01000000156',
                palette: 'sand',
            ),
            self::persona(
                key: 'mai',
                name: ['ar' => 'مي عبد الله', 'en' => 'Mai Abdallah'],
                headline: ['ar' => 'مصوّرة مناسبات وأطفال', 'en' => 'Event and children photographer'],
                bio: ['ar' => 'أصوّر أعياد الميلاد والعائلات بأسلوب طبيعي ومرح.', 'en' => 'I photograph birthdays and families in a natural, playful style.'],
                city: ['ar' => 'الجيزة، مصر', 'en' => 'Giza, Egypt'],
                services: [
                    [['ar' => 'تصوير عيد ميلاد', 'en' => 'Birthday photography'], ['ar' => 'ثلاث ساعات و١٠٠ صورة معدّلة.', 'en' => 'Three hours and 100 edited photos.'], 3500],
                    [['ar' => 'جلسة عائلية', 'en' => 'Family session'], ['ar' => 'ساعة في مكان مفتوح.', 'en' => 'An hour outdoors.'], 2500],
                ],
                directory: ['photography', 'giza', false],
                phone: '01000000157',
                palette: 'teal',
            ),
        ];
    }

    /**
     * @param  array{ar: string, en: string}  $name
     * @param  array{ar: string, en: string}  $headline
     * @param  array{ar: string, en: string}  $bio
     * @param  array{ar: string, en: string}  $city
     * @param  list<array{0: array{ar: string, en: string}, 1: array{ar: string, en: string}, 2: int}>  $services  name, summary, starting price in EGP
     * @param  array{0: string, 1: string, 2: bool}  $directory  category, governorate, works online
     * @return array<string, mixed>
     */
    private static function persona(string $key, array $name, array $headline, array $bio, array $city, array $services, array $directory, string $phone, string $palette): array
    {
        $body = ['ar' => "<p>{$bio['ar']}</p>", 'en' => "<p>{$bio['en']}</p>"];

        return [
            'user' => ['name' => $name['en'], 'email' => $key.'@tawasol.test', 'locale' => 'ar'],
            'workspace' => $name['en'],
            'plan' => 'free',
            'profile' => [
                'name' => $name,
                'headline' => $headline,
                'bio' => $bio,
                'location' => $city,
                'public_email' => "hello@{$key}-demo.test",
                'public_phone' => $phone,
                'social_links' => [],
                'photo' => 'portrait:'.substr($phone, -3).':'.$palette,
            ],
            'services' => array_map(static fn (array $service): array => [
                'name' => $service[0],
                'summary' => $service[1],
                'description' => $service[1],
                'price_type' => 'starting_at', 'price_amount' => $service[2], 'currency' => 'EGP',
            ], $services),
            'websites' => [[
                'name' => $name['en'],
                'slug' => $key,
                'preset' => 'freelancer',
                'locales' => ['ar', 'en'],
                'daily_visits' => 8,
                'directory' => $directory,
                'sections' => [
                    'hero' => ['content' => ['title' => $name, 'subtitle' => $headline]],
                    'about' => ['content' => ['body' => $body]],
                ],
            ]],
        ];
    }
}
