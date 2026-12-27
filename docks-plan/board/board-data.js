// Tawasol — board data. Claude updates this file as work progresses.
// Status values: todo | doing | waiting | done   ·   owner: dev (Claude) | you
window.BOARD = {
  updatedAt: "2026-12-27T21:00:00+02:00",

  sprint: {
    name: "Sprint 1",
    goal: "المشروع تحت git و CI، والموديولات والترجمة جاهزين، وواجهة الداشبورد بـ Blade شغالة عربي (RTL) وإنجليزي.",
    start: "2026-12-27",
    end: "2027-01-09"
  },

  tasks: [
    // P0-01 Version control
    { id: "S1-01", ticket: "P0-01", owner: "dev", size: "S", status: "done", title: "مراجعة ‎.gitignore‎ وعمل git init", note: "الـ repo كان موجود من عندك (فرع master). اتأكدت إن مفيش ‎.env‎ ولا sqlite متسجلين، وزودت ‎.claude/settings.local.json‎ و ‎/coverage‎ للـ ‎.gitignore‎." },
    { id: "S1-02", ticket: "P0-01", owner: "dev", size: "S", status: "done", title: "أول commit: هيكل Laravel + وثائق الخطة", note: "موجودين من عندك: 931681c (laravel app) و 921e51c (plan). شغلي كله على فرع sprint-1.", commit: "931681c · 921e51c" },
    // P0-04 Quality tooling + Boost
    { id: "S1-03", ticket: "P0-04", owner: "dev", size: "S", status: "done", title: "تثبيت إرشادات Laravel Boost (boost:install)", note: "CLAUDE.md بقى فيه 8 guidelines (Laravel 13، Pest، Pint، PHP…) و5 skills في ‎.claude/skills‎." },
    // P0-03 Local environment
    { id: "S1-04", ticket: "P0-03", owner: "dev", size: "S", status: "done", title: "تجهيز ‎.env.example‎ والـ ‎.env‎ المحلي (اسم Tawasol، العربي افتراضي، MySQL للسيرفر)", note: "APP_NAME=Tawasol و APP_LOCALE=ar و FALLBACK=en في الاتنين. SQLite محلي، وبلوك MySQL متعلّق عليه للسيرفر. المفاتيح السرية ما اتلمستش." },
    { id: "S1-05", ticket: "P0-03", owner: "dev", size: "S", status: "done", title: "التأكد إن ‎composer setup‎ شغال على نسخة نظيفة (clone)", note: "على clone نظيف: composer install و ‎.env‎ و key و migrate (ملف SQLite اتعمل لوحده) و npm install و vite build نجحوا، والتستات 2/2 عدّت. في المشروع نفسه: npm install اتعمل، و package-lock.json اتضاف عشان التثبيت يتكرر بنفس النسخ (npm ci في CI)." },
    // P0-04 Quality tooling
    { id: "S1-06", ticket: "P0-04", owner: "dev", size: "S", status: "done", title: "إعداد Pint (preset laravel + strict_types) وتنسيق الكود", note: "pint.json بالـ preset بتاع laravel ومعاه declare_strict_types. اتنسق 27 ملف واتضاف strict_types في app و config و routes و database و tests. التطبيق بيقوم عادي والتستات 2/2." },
    { id: "S1-07", ticket: "P0-04", owner: "dev", size: "S", status: "done", title: "تثبيت Larastan (level 5) والوصول لصفر أخطاء", note: "larastan/larastan v3.16 (dev). phpstan.neon على level 5 وبيحلل app و bootstrap و config و database و routes. النتيجة: 0 أخطاء." },
    { id: "S1-08", ticket: "P0-04", owner: "dev", size: "S", status: "done", title: "اختبارات Pest Arch الأساسية (presets + strict types + منع دوال الـ debug)", note: "tests/Arch/PresetsTest.php فيه presets: php و security و laravel، وتست suite جديدة اسمها Arch في phpunit.xml. الـ laravel preset مستثني منه App\\Modules عشان بيتعارض مع هيكل الموديولات، وقواعد الموديولات هتتكتب في S1-15. وفيه قاعدة منفصلة بتمنع dd و dump و env و exit في كل الكود. جربتها على ملف مؤقت فيه مخالفات ومسكتها كلها." },
    { id: "S1-09", ticket: "P0-04", owner: "dev", size: "S", status: "done", title: "سكريبتات Composer: lint / analyse / test / check", note: "composer lint بيظبط التنسيق، و composer lint:check بيكشف بس من غير ما يعدّل، و composer analyse بيشغّل Larastan. أما composer check فبيشغّل الثلاثة (التنسيق والتحليل والتستات) زي الـ CI بالظبط، وده اللي تشغّله قبل أي PR. جربته على ملف متنسق غلط عن قصد ووقف عند Pint برسالة خطأ." },
    { id: "S1-10", ticket: "P0-01", owner: "dev", size: "S", status: "done", title: "قالب الـ Pull Request بقائمة Definition of Done", note: "‎.github/pull_request_template.md‎ فيه رقم التاسك، والتغيير وسببه، واتعمل test إزاي، وسكرينشوتس بالعربي والإنجليزي وعلى 375px، وكل بنود الـ DoD التسعة من الـ roadmap (§1.3). GitHub هيعرضه لوحده في أي PR جديد بعد ما الـ repo يترفع (S1-F1)." },
    // P0-05 CI
    { id: "S1-11", ticket: "P0-05", owner: "dev", size: "S", status: "done", title: "GitHub Actions CI: Pint + PHPStan + Pest على MySQL + npm build", note: "‎.github/workflows/ci.yml‎ فيه شغلين بيتنفذوا مع بعض. الأول للتنسيق والتحليل (Pint و Larastan). التاني للتستات: بيشغّل سيرفر MySQL 8.4، وبعدين npm ci و build، وبعدين Pest. بيشتغل مع كل PR ومع كل push على main/master. اتأكدت إن متغيرات الـ CI بتغلب إعداد SQLite اللي في phpunit.xml، يعني التستات هناك بتشتغل على MySQL فعلًا. أول تشغيل حقيقي هيكون بعد ما ترفع الـ repo (S1-F1)." },
    // P0-02 ADRs
    { id: "S1-12", ticket: "P0-02", owner: "dev", size: "S", status: "done", title: "قالب ADR وكتابة ADR-001 لحد ADR-006", note: "في ‎docks-plan/adr/‎ فيه README فيه فهرس، وقالب، و6 قرارات. 001 لغة الداشبورد ولغة الموقع، و002 Blade و Fortify و Alpine، و003 SQLite محلي و MySQL في الـ CI والسيرفر، و006 هيكل الموديولات والـ views، ودول Accepted. أما 004 دومين منفصل للمواقع و005 الاستضافة فلسه Proposed، ومستنيين قرارك لما تشتري الدومينات (S1-F6) وقبل ما نجهز الـ staging." },
    // P0-06 Module skeleton
    { id: "S1-13", ticket: "P0-06", owner: "dev", size: "M", status: "done", title: "أساس الموديولات: app/Modules + اكتشاف الـ listeners والـ policies أوتوماتيك", note: "سطر واحد في bootstrap/app.php بيخلي Laravel يلاقي الـ listeners جوه app/Modules/*/Listeners لوحده، والـ policies اللي في Modules/X/Policies بيلاقيها لوحده من غير أي إعداد. جربت الاتنين على موديول مؤقت ونجحوا. ما عملتش ModuleServiceProvider أساسي لأنه كان هيطلع فاضي، فكل موديول بيورث ServiceProvider العادي، والتسجيل بيحصل في bootstrap/providers.php (S1-14)." },
    { id: "S1-14", ticket: "P0-06", owner: "dev", size: "S", status: "done", title: "أول موديول: Workspace (shell) ومسجّل في bootstrap/providers.php", note: "app/Modules/Workspace/Providers/WorkspaceServiceProvider اتعمل بـ make:provider، فاتسجّل لوحده في bootstrap/providers.php. ما عملتش فولدرات فاضية: كل فولدر (Models و Actions …) هيتعمل لما يبقى فيه كود حقيقي في P0-10، والهيكل الكامل موجود في الـ README (S1-16). التطبيق بيقوم عادي، و PHPStan صفر أخطاء، والتستات عدّت." },
    { id: "S1-15", ticket: "P0-06", owner: "dev", size: "S", status: "done", title: "اختبارات Arch لحدود الموديولات", note: "tests/Arch/ModulesTest.php بيعمل القواعد لوحده لأي فولدر في app/Modules. فيه 3 فولدرات عامة: Contracts و DTOs و Events، وأي موديول تاني يقدر يستخدمها، وباقي الفولدرات محدش يستخدمها غير الموديول نفسه. وفيه كمان: الـ DTOs لازم readonly، والـ Contracts لازم interfaces، وقواعد الأسماء للـ controllers والـ requests والـ policies والـ jobs، و Support ممنوع يعتمد على أي موديول، وكل provider لازم يكون متسجّل. جربتها على موديولين وهميين فيهم مخالفات عن قصد، والأربع مخالفات اتمسكوا، والاستخدام المسموح عدّى." },
    { id: "S1-16", ticket: "P0-06", owner: "dev", size: "S", status: "done", title: "توثيق قواعد الموديولات (README)", note: "app/Modules/README.md فيه هيكل الموديول، والقواعد الخمسة، وأوامر make:* جاهزة لموديول جديد، وفين يتحط أي حاجة مش PHP. الأوامر دي جربتها فعلًا على موديول Crm مؤقت: الـ factory والـ policy اتلقطوا أوتوماتيك، وقواعد الـ Arch عدّت على الكود اللي اتولّد. الملاحظة الوحيدة إن الملفات اللي make:* بيعملها بتطلع من غير strict_types، و composer lint بيصلحها، وكتبت ده في الـ README." },
    // P0-07 Localization
    { id: "S1-17", ticket: "P0-07", owner: "dev", size: "M", status: "done", title: "ملفات الترجمة ar/en (auth, validation, passwords, pagination)", note: "الملفات الإنجليزية جت من lang:publish، والعربي كتبته كامل، وفيه كل قواعد الـ validation (حوالي 120 رسالة) وأسماء الحقول المشتركة. رسايل required و present و prohibited بقت 'حقل :attribute مطلوب' عشان الجملة تبقى صح نحويًا مع الكلمات المؤنثة زي كلمة المرور. وفيه اختبار tests/Arch/TranslationsTest.php بيتأكد إن العربي والإنجليزي فيهم نفس الملفات ونفس المفاتيح ونفس الـ placeholders. جربته بمفتاح ناقص وبـ placeholder غلط، ومسك الاتنين." },
    { id: "S1-18", ticket: "P0-07", owner: "dev", size: "S", status: "done", title: "Middleware اللغة + اللغات المدعومة + helper للاتجاه (rtl/ltr)", note: "اللغات المدعومة في enum اسمه App\\Enums\\Locale، وفيه direction() بترجع rtl أو ltr، و nativeName()، و current(). الـ middleware اسمه SetLocale وبيختار اللغة بالترتيب ده: اللغة اللي المستخدم محددها في حسابه (هتشتغل في P0-09 عن طريق HasLocalePreference)، وبعدها اللغة اللي اختارها من زرار اللغة، وبعدها لغة المتصفح، ولو مفيش يبقى عربي. والـ route بتاع زرار اللغة اسمه POST /locale (locale.update). عليهم 12 اختبار بيغطوا كل الحالات، ومنها رسايل الخطأ بالعربي والإنجليزي. ملحوظة للتستات اللي جاية: Symfony بيبعت Accept-Language: en-us لوحده في كل request، فأي اختبار بيعتمد على اللغة لازم يحدد الهيدر." },
    { id: "S1-19", ticket: "P0-07", owner: "dev", size: "S", status: "done", title: "Helper لتنسيق التواريخ والأرقام والعملة حسب اللغة", note: "App\\Support\\Localization\\LocalizedFormatter فيه 5 دوال: number، و money (بياخد المبلغ بأصغر وحدة، يعني قروش، وبيعرف عدد الكسور لكل عملة: EGP 2 و JPY 0 و KWD 3)، و date، و dateTime، و relative اللي بتطلع حاجات زي 'منذ 5 دقائق'. الأرقام بتطلع إنجليزي (1,500.50) في اللغتين، والتواريخ بتتحول لتوقيت القاهرة لحد ما كل workspace يبقى ليه توقيته في P0-10. عليه 15 اختبار. اختبارات العملة بتتأكد من الأرقام بس مش النص كله، لأن رمز العملة والعلامات الخفية بيختلفوا من نسخة ICU لنسخة، وده كان هيفشّل الـ CI." },
    { id: "S1-20", ticket: "P0-07", owner: "dev", size: "S", status: "done", title: "اختبار يمنع الـ CSS الفيزيائي (ml- / mr- / text-left …) في الـ views", note: "tests/Arch/LogicalCssTest.php بيدور في كل ملفات resources/views و resources/js على أي كلاس فيزيائي، زي ml و mr و pl و pr و left و right و text-left و float و border-l و rounded-tl، حتى لو قدامه variant زي md: أو hover:. ولو لقى حاجة بيكتب الملف ورقم السطر. الاستثناء الوحيد إن الكلاس يكون مكتوب بـ rtl: أو ltr: قدامه، لأن ده تخصيص مقصود. جربته على 7 مخالفات و12 كلاس سليم، ومسك السبعة ومسكش ولا كلاس سليم. صفحة welcome الافتراضية كان فيها 13 مخالفة، فاستبدلتها بصفحة بسيطة بالعربي والإنجليزي، ونصوصها في lang/*/welcome.php." },
    // P0-08 Dashboard layouts & UI kit
    { id: "S1-21", ticket: "P0-08", owner: "dev", size: "S", status: "done", title: "أساس الواجهة: Alpine.js + ألوان البراند + خط عربي/لاتيني", note: "اتثبت Alpine.js 3.17 (dev dependency، وده اللي وافقت عليه) واتشغّل في app.js. اللون الأساسي (brand) teal، ومتعرّف في app.css. الـ views بتستخدم brand-* مش teal-*، فلو حبيت تغيّر اللون بتغيّره في مكان واحد. الخط IBM Plex Sans Arabic، وفيه عربي ولاتيني بنفس التصميم. ملفاته بتتنزّل وقت الـ build وبتتحفظ في public/build (self-hosted زي ما الخطة طالبة)، و4 ملفات بس بتتعمل لها preload. الـ build نجح، والتستات 52 من 52." },
    { id: "S1-22", ticket: "P0-08", owner: "dev", size: "M", status: "done", title: "الـ Layouts والـ partials (app / guest / admin / preview)", note: "فيه 4 layouts في resources/views/layouts، وبتستخدمها بـ <x-layouts::app> وأخواتها. app و admin بيشتركوا في هيكل واحد (shell): سايدبار ثابت على الشاشات الكبيرة، وعلى الموبايل بيتفتح كدرج من ناحية البداية (يمين في العربي وشمال في الإنجليزي) بـ Alpine ويتقفل بـ Esc. فيه كمان topbar، وزرار اللغة، و breadcrumbs، ورسايل flash، وعنوان الصفحة ومكان للأزرار جنبه، ولينك 'تخطَّ إلى المحتوى'. قايمة التنقل فيها 6 عناصر، وأي route لسه مش موجود بيظهر 'قريبًا' ومش بيتداس عليه، ولما الـ route يتعمل بيتحول للينك لوحده. صفحة المعاينة (preview) بتاخد لغة الموقع مش لغة الداشبورد. ومكوّن الأيقونات (Heroicons) بيقلب الأسهم لوحده في الـ RTL. كل صفحات الداشبورد noindex. عليهم 17 اختبار render." },
    { id: "S1-23", ticket: "P0-08", owner: "dev", size: "M", status: "done", title: "مكونات UI (1): button, input, select, textarea, error, card, badge", note: "المكونات في components/ui، ومعاها label. الزرار بيكون type=button لو ما حددتش النوع، وبيتحول لـ <a> لو اديته href. الحقول بتربط الـ label بالـ input، ولما يحصل خطأ بتحط aria-invalid و aria-describedby. وبعد أي submit فشل بترجّع القيمة اللي كانت مكتوبة، إلا الباسورد. الحقول اللي جوه arrays (زي profile[name][en]) بتتحول للـ id والمفتاح الصح عن طريق كلاس App\\Support\\Forms\\FieldName. حقول البريد واللينك والتليفون بتبقى LTR لوحدها جوه الصفحة العربي. ولو كتبت variant أو لون مش موجود بيطلع خطأ واضح بدل ما يظهر من غير تنسيق. عليهم 21 اختبار. كمان اختبار الـ CSS بقى يتجاهل تعليقات Blade، لأنه مسك 'left-to-right' جوه تعليق بالغلط." },
    { id: "S1-24", ticket: "P0-08", owner: "dev", size: "M", status: "done", title: "مكونات UI (2): table, modal, tabs, empty-state, pagination, locale-tabs", note: "الـ modal معمول بعنصر <dialog> الأصلي، فالمتصفح بيحبس الـ focus جواه، وبيقفله بـ Esc، وبيرجّع الـ focus للزرار اللي فتحه، من غير أي plugin. بتفتحه بـ \$dispatch('open-modal', 'name'). التبويبات ماشية على معيار WAI-ARIA، والأسهم في الكيبورد بتتعكس في العربي. تبويبات اللغة (locale-tabs) بتفتح أوتوماتيك على أول لغة فيها خطأ validation وبتعلّم عليها، ولو الموقع بلغة واحدة مفيش تبويبات خالص. وكل locale-panel بتحط lang و dir بتوع لغتها، فالعربي بيتكتب RTL حتى لو الداشبورد إنجليزي. الـ pagination بقى view بتاعنا وهو الافتراضي، لأن view بتاع Laravel بيستخدم كلاسات فيزيائية. وفيه table و th و td و empty-state. عليهم 16 اختبار، وكل التستات 108 من 108." },
    { id: "S1-25", ticket: "P0-08", owner: "dev", size: "S", status: "done", title: "صفحة عرض الـ UI kit (محلي فقط) + اختبارات render عربي/إنجليزي", note: "افتح /ui-kit بعد php artisan serve أو composer run dev. الصفحة فيها كل المكونات في 13 قسم: الألوان والخطوط والأزرار والشارات والحقول والحقول لكل لغة والتبويبات والبطاقات والجدول مع الصفحات والحالة الفاضية والـ dialog والأيقونات والأرقام والتواريخ. فيها رسايل flash وأخطاء validation تجريبية عشان تشوف شكل حالة الخطأ، وجدول بأسماء عربي وإنجليزي مع بعض عشان نختبر الـ bidi. على أي environment غير local والتستات بترجع 404. اتراجعت بالعين في المتصفح بالعربي والإنجليزي، وطلع منها bugين في مكونات S1-24 واتصلحوا في commit لوحده (912fa77): الأول إن labels الحقول ورسايل الخطأ كانت بتاخد اتجاه لغة المحتوى بدل اتجاه الداشبورد، والتاني scrollbar صغير ظاهر في شريط التبويبات. عليها 5 اختبارات، وكل التستات 116 من 116." },

    // Your tasks (founder)
    { id: "S1-F1", ticket: "P0-01", owner: "you", size: "S", status: "todo", title: "إنشاء repo على GitHub (private) + push + حماية فرع main", note: "اعمل repo private فاضي (من غير README). لو عايز الفرع الأساسي اسمه main زي الخطة، نفّذ الأول: git branch -m master main. بعدها: git remote add origin https://github.com/<user>/tawasol.git ثم git push -u origin main (أو master لو ما غيرتش الاسم) ثم git push -u origin sprint-1. افتح PR من sprint-1 للفرع الأساسي، وأول ما الـ CI يعدّي فعّل حماية الفرع: PR إجباري وفحوصات quality و tests لازم تعدّي." },
    { id: "S1-F2", ticket: "V-01", owner: "you", size: "S", status: "todo", title: "ICP لكل موجة + سكريبت المقابلات بالعربي", note: "الأسئلة جاهزة في الـ roadmap §3.1" },
    { id: "S1-F3", ticket: "V-02", owner: "you", size: "M", status: "todo", title: "بدء المقابلات (الهدف 12–16 مقابلة لحد أسبوع 4)", note: "" },
    { id: "S1-F4", ticket: "V-03", owner: "you", size: "S", status: "todo", title: "تحليل المنافسين (5–8 بدائل)", note: "" },
    { id: "S1-F5", ticket: "V-04", owner: "you", size: "S", status: "todo", title: "Sitemap و 5 user flows", note: "" },
    { id: "S1-F6", ticket: "P0-15", owner: "you", size: "S", status: "todo", title: "الحسابات الخارجية: الدومينات، بوتات Telegram، Turnstile، مزود الإيميل", note: "" }
  ],

  // Roadmap tickets. A ticket's status is computed from its sprint tasks when it has any;
  // otherwise the status here is used.
  phases: [
    { id: "V",  name: "Track V — الاكتشاف والتصميم (عليك)" },
    { id: "P0", name: "المرحلة 0 — الأساس" },
    { id: "P1", name: "المرحلة 1 — الدورة الكاملة (Core Loop)" },
    { id: "P2", name: "المرحلة 2 — عمق الـ Builder والـ Onboarding" },
    { id: "P3", name: "المرحلة 3 — باقة المهن وعمق الـ CRM" },
    { id: "P4", name: "المرحلة 4 — الاشتراكات والإطلاق" }
  ],

  tickets: [
    { id: "V-01", phase: "V", size: "S", title: "ICP & interview script (Arabic)" },
    { id: "V-02", phase: "V", size: "M", title: "12–16 customer interviews" },
    { id: "V-03", phase: "V", size: "S", title: "Competitor teardown" },
    { id: "V-04", phase: "V", size: "S", title: "Sitemap & 5 user flows" },
    { id: "V-05", phase: "V", size: "M", title: "Low-fidelity wireframes" },
    { id: "V-06", phase: "V", size: "M", title: "Visual design: theme \"Minimal\"" },
    { id: "V-07", phase: "V", size: "S", title: "Waitlist & beta list" },
    { id: "V-08", phase: "V", size: "S", title: "Gate A review" },
    { id: "V-09", phase: "V", size: "M", title: "Preset demo copy (ar/en)" },

    { id: "P0-01", phase: "P0", size: "S", title: "Version control" },
    { id: "P0-02", phase: "P0", size: "S", title: "ADRs for accepted decisions" },
    { id: "P0-03", phase: "P0", size: "S", title: "Local environment" },
    { id: "P0-04", phase: "P0", size: "S", title: "Quality tooling + Boost" },
    { id: "P0-05", phase: "P0", size: "S", title: "CI pipeline" },
    { id: "P0-06", phase: "P0", size: "M", title: "Module skeleton" },
    { id: "P0-07", phase: "P0", size: "M", title: "Localization foundation" },
    { id: "P0-08", phase: "P0", size: "L", title: "Dashboard layouts & Blade UI kit" },
    { id: "P0-09", phase: "P0", size: "M", title: "Auth flows (Fortify + Blade)" },
    { id: "P0-10", phase: "P0", size: "L", title: "Workspace & tenancy core" },
    { id: "P0-11", phase: "P0", size: "S", title: "Isolation test kit" },
    { id: "P0-12", phase: "P0", size: "S", title: "Entitlements foundation" },
    { id: "P0-13", phase: "P0", size: "M", title: "Staging environment" },
    { id: "P0-14", phase: "P0", size: "M", title: "Admin area skeleton" },
    { id: "P0-15", phase: "P0", size: "S", title: "External accounts (founder)" },

    { id: "P1-01", phase: "P1", size: "M", title: "Professional Profile basics" },
    { id: "P1-02", phase: "P1", size: "M", title: "Services catalog basics" },
    { id: "P1-03", phase: "P1", size: "L", title: "Section framework" },
    { id: "P1-04", phase: "P1", size: "M", title: "Five section types" },
    { id: "P1-05", phase: "P1", size: "L", title: "Theme #1 \"Minimal\"" },
    { id: "P1-06", phase: "P1", size: "M", title: "Website CRUD + Freelancer preset" },
    { id: "P1-07", phase: "P1", size: "L", title: "Editor v0" },
    { id: "P1-08", phase: "P1", size: "S", title: "Theme v0" },
    { id: "P1-09", phase: "P1", size: "M", title: "Publishing & versions" },
    { id: "P1-10", phase: "P1", size: "L", title: "Public delivery" },
    { id: "P1-24", phase: "P1", size: "S", title: "SEO settings v0" },
    { id: "P1-11", phase: "P1", size: "M", title: "Form intake endpoint" },
    { id: "P1-12", phase: "P1", size: "M", title: "CRM core + Intake" },
    { id: "P1-13", phase: "P1", size: "M", title: "Leads inbox v0" },
    { id: "P1-14", phase: "P1", size: "M", title: "Notifications core + email" },
    { id: "P1-15", phase: "P1", size: "S", title: "Dogfood on staging" },
    { id: "P1-16", phase: "P1", size: "L", title: "Telegram connection" },
    { id: "P1-17", phase: "P1", size: "S", title: "Telegram new-lead message" },
    { id: "P1-18", phase: "P1", size: "S", title: "Notification settings v0" },
    { id: "P1-19", phase: "P1", size: "S", title: "Product events" },
    { id: "P1-20", phase: "P1", size: "M", title: "Admin v0" },
    { id: "P1-21", phase: "P1", size: "S", title: "Abuse basics" },
    { id: "P1-22", phase: "P1", size: "M", title: "End-to-end & resilience tests" },
    { id: "P1-23", phase: "P1", size: "M", title: "Production + alpha" },

    { id: "P2-01", phase: "P2", size: "L", title: "Editor v1" },
    { id: "P2-02", phase: "P2", size: "L", title: "Profile expansion" },
    { id: "P2-03", phase: "P2", size: "M", title: "Media module" },
    { id: "P2-04", phase: "P2", size: "L", title: "Profile-bound sections" },
    { id: "P2-05", phase: "P2", size: "L", title: "Content & catalog sections" },
    { id: "P2-06", phase: "P2", size: "M", title: "Variants" },
    { id: "P2-07", phase: "P2", size: "L", title: "Theme #2 \"Modern\"" },
    { id: "P2-08", phase: "P2", size: "M", title: "Theme v1" },
    { id: "P2-09", phase: "P2", size: "L", title: "Bilingual websites" },
    { id: "P2-10", phase: "P2", size: "L", title: "SEO pack" },
    { id: "P2-11", phase: "P2", size: "M", title: "Presets" },
    { id: "P2-12", phase: "P2", size: "L", title: "Onboarding wizard" },
    { id: "P2-13", phase: "P2", size: "S", title: "Share kit" },
    { id: "P2-14", phase: "P2", size: "S", title: "WhatsApp click-to-chat" },
    { id: "P2-15", phase: "P2", size: "M", title: "Theme QA pass" },
    { id: "P2-16", phase: "P2", size: "S", title: "Private beta ops" },
    { id: "P2-17", phase: "P2", size: "S", title: "Theme gallery" },
    { id: "P2-18", phase: "P2", size: "S", title: "Download CV" },

    { id: "P3-15", phase: "P3", size: "M", title: "Locations & working hours" },
    { id: "P3-16", phase: "P3", size: "L", title: "Appointment requests (\"Book appointment\")" },
    { id: "P3-17", phase: "P3", size: "M", title: "Professional presets" },
    { id: "P3-01", phase: "P3", size: "M", title: "Leads list v1" },
    { id: "P3-02", phase: "P3", size: "M", title: "Pipeline board" },
    { id: "P3-03", phase: "P3", size: "L", title: "Contact page" },
    { id: "P3-04", phase: "P3", size: "S", title: "Notes" },
    { id: "P3-05", phase: "P3", size: "M", title: "Follow-ups & reminders" },
    { id: "P3-06", phase: "P3", size: "S", title: "Manual creation" },
    { id: "P3-07", phase: "P3", size: "S", title: "Tags" },
    { id: "P3-08", phase: "P3", size: "S", title: "Spam folder" },
    { id: "P3-09", phase: "P3", size: "S", title: "Visitor auto-reply" },
    { id: "P3-10", phase: "P3", size: "M", title: "Notification preferences v1 & delivery log" },
    { id: "P3-11", phase: "P3", size: "M", title: "Site analytics v0" },
    { id: "P3-12", phase: "P3", size: "M", title: "Owner dashboard home" },
    { id: "P3-13", phase: "P3", size: "M", title: "Data portability & deletion" },
    { id: "P3-14", phase: "P3", size: "S", title: "Beta learning loop" },

    { id: "P4-01", phase: "P4", size: "S", title: "Gateway decision (D8)" },
    { id: "P4-02", phase: "P4", size: "L", title: "Gateway integration" },
    { id: "P4-03", phase: "P4", size: "L", title: "Plans & subscription lifecycle" },
    { id: "P4-04", phase: "P4", size: "M", title: "Entitlement enforcement & usage meters" },
    { id: "P4-05", phase: "P4", size: "M", title: "Downgrade & expiry" },
    { id: "P4-06", phase: "P4", size: "M", title: "Billing UI" },
    { id: "P4-07", phase: "P4", size: "S", title: "Admin billing tools" },
    { id: "P4-08", phase: "P4", size: "S", title: "Multi-website enablement" },
    { id: "P4-09", phase: "P4", size: "S", title: "\"Made with Tawasol\" badge" },
    { id: "P4-10", phase: "P4", size: "L", title: "Theme #3 \"Executive\"" },
    { id: "P4-11", phase: "P4", size: "M", title: "Legal & trust" },
    { id: "P4-12", phase: "P4", size: "M", title: "Marketing site, pricing & help" },
    { id: "P4-13", phase: "P4", size: "L", title: "Production hardening" },
    { id: "P4-14", phase: "P4", size: "S", title: "Launch" }
  ]
};
