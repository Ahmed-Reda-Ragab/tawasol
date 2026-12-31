# لوحة الأدمن وتنبيهات تيليجرام

الموقع: https://tawasol.el-programmer.com

> الملف ده على Git، فما تكتبش فيه أي باسورد أو token. مكانهم `.env` على السيرفر بس.

## 1. دخول لوحة الأدمن

- **الرابط:** https://tawasol.el-programmer.com/login
- **الإيميل:** `admin@tawasol.test`
- **الباسورد:** اللي ظهر في آخر الـ seeder، أو قيمة `DEMO_PASSWORD` في `.env` لو حددتها قبل تشغيله.

أول مرة لازم تفعّل التحقق بخطوتين:

1. افتح https://tawasol.el-programmer.com/settings/security واضغط **تفعيل**.
2. امسح الـ QR بتطبيق Google Authenticator، واكتب الـ 6 أرقام، واضغط **تأكيد وتفعيل**.
3. احفظ أكواد الاسترجاع عندك.
4. افتح https://tawasol.el-programmer.com/admin (هيطلب الباسورد مرة تانية).

**ضاع الباسورد؟** الأمرين دول بيمسحوا الحسابات التجريبية وبياناتها ويعملوها من جديد بباسورد جديد:

```bash
cd ~/tawasol.el-programmer.com
php artisan demo:remove
php artisan db:seed --class=DemoSeeder
```

**المواقع التجريبية مش ظاهرة في `/explore`؟** الأمر ده بيضيفها من غير ما يمسح حاجة. ولو `APP_ENV=production` مش هتظهر في كل الأحوال:

```bash
php artisan db:seed --class=DemoDirectorySeeder
```

**عايز تجرّب «اطلب عرض سعر»؟** الأمر ده بيضيف 7 مهنيين تجريبيين بنفس باسورد الحسابات الموجودة، وبيضيف المواقع التجريبية للدليل. بعدها افتح https://tawasol.el-programmer.com/explore/request:

```bash
php artisan db:seed --class=DemoProfessionalsSeeder
```

**عايز حسابك إنت يبقى أدمن؟** سجّل حساب عادي وبعدها:

```bash
php artisan staff:grant your@email.com
```

ولإلغاء الصلاحية ضيف `--revoke`. لو التسجيل مقفول، حط `BETA_MODE=open` في `.env` وشغّل `php artisan optimize`.

### صفحات الأدمن

| الصفحة | بتعمل فيها إيه |
|---|---|
| [/admin](https://tawasol.el-programmer.com/admin) | نظرة عامة |
| [/admin/users](https://tawasol.el-programmer.com/admin/users) | المستخدمون |
| [/admin/workspaces](https://tawasol.el-programmer.com/admin/workspaces) | مساحات العمل |
| [/admin/websites](https://tawasol.el-programmer.com/admin/websites) | المواقع: إيقاف موقع برسالة لصاحبه، أو رفع الإيقاف |
| [/admin/billing](https://tawasol.el-programmer.com/admin/billing) | الفوترة: تأكيد دفع يدوي، أو منح باقة أو تجربة |
| [/admin/abuse-reports](https://tawasol.el-programmer.com/admin/abuse-reports) | البلاغات |
| [/admin/invites](https://tawasol.el-programmer.com/admin/invites) | دعوات النسخة التجريبية |
| [/admin/waitlist](https://tawasol.el-programmer.com/admin/waitlist) | قائمة الانتظار |
| [/admin/feedback](https://tawasol.el-programmer.com/admin/feedback) | الملاحظات |

### حسابات العملاء التجريبية

كلهم بنفس باسورد الأدمن.

| الإيميل | النوع | الموقع |
|---|---|---|
| `sara@tawasol.test` | مصممة | [/sara](https://tawasol.el-programmer.com/sara) |
| `karim@tawasol.test` | استشاري | [/karim](https://tawasol.el-programmer.com/karim) |
| `laila@tawasol.test` | مصورة | [/laila](https://tawasol.el-programmer.com/laila) |
| `omar@tawasol.test` | مبرمج (CV) | [/omar](https://tawasol.el-programmer.com/omar) |
| `nextstack@tawasol.test` | شركة | [/nextstack](https://tawasol.el-programmer.com/nextstack) و[/nextstack-academy](https://tawasol.el-programmer.com/nextstack-academy) |
| `dr.mona@tawasol.test` | دكتورة | [/dr-mona](https://tawasol.el-programmer.com/dr-mona) |
| `youssef@tawasol.test` | محامي | [/demerdash](https://tawasol.el-programmer.com/demerdash) |
| `nadia@tawasol.test` | محاسبة | [/nadia](https://tawasol.el-programmer.com/nadia) |

**قبل ما مستخدمين حقيقيين يدخلوا:** اعمل حساب أدمن بإيميلك، وشغّل `php artisan demo:remove`، وغيّر `APP_ENV` لـ `production`، وشغّل `php artisan optimize`.

## 2. بيانات تيليجرام: تجيبها منين

| السطر في `.env` | منين |
|---|---|
| `TELEGRAM_BOT_TOKEN` | من **@BotFather** جوه تيليجرام |
| `TELEGRAM_BOT_USERNAME` | الـ username اللي هتختاره للبوت عند BotFather، من غير `@` |
| `TELEGRAM_WEBHOOK_SECRET` | مش من تيليجرام. إنت بتعمله بأمر على السيرفر |

الـ chat id مش مطلوب: بيتسجل لوحده لما صاحب الحساب يربط تيليجرام.

### الـ token والـ username

1. افتح تيليجرام وابحث عن **@BotFather** (الحساب اللي عليه علامة التوثيق)، أو افتح https://t.me/BotFather.
2. ابعت `/newbot`.
3. اكتب اسم البوت اللي الناس هتشوفه، مثلًا `تنبيهات تواصل`.
4. اكتب username بالإنجليزي ينتهي بـ `bot`، مثلًا `tawasol_alerts_bot`. لو محجوز جرّب غيره.
5. BotFather هيرد برسالة فيها الـ token، وشكله أرقام وبعدها `:` وبعدها حروف. انسخه كله.

**عايز الـ token تاني بعدين؟** ابعت `/mybots` لـ BotFather، واختار البوت، ثم **API Token**. ومن نفس المكان تلغيه وتاخد واحد جديد لو اتسرّب.

### الـ secret

```bash
openssl rand -hex 32
```

انسخ الناتج زي ما هو. التطبيق بيستخدمه عشان يتأكد إن الرسائل جاية من تيليجرام فعلًا.

## 3. التشغيل

في `.env` على السيرفر:

```ini
TELEGRAM_BOT_TOKEN="التوكن من BotFather"
TELEGRAM_BOT_USERNAME=tawasol_alerts_bot
TELEGRAM_WEBHOOK_SECRET=ناتج-الأمر-اللي-فوق
QUEUE_WORK_FROM_SCHEDULER=true
```

بعدها:

```bash
cd ~/tawasol.el-programmer.com
php artisan optimize
php artisan telegram:set-webhook
```

المفروض يطلع `Telegram now posts the updates of @...`. شغّل الأمرين تاني لو غيّرت البوت أو الـ token أو الـ secret أو الدومين.

ولازم الـ Cron ده يكون شغال كل دقيقة (cPanel ← Cron Jobs)، لأنه اللي بيبعت التنبيهات:

```
cd ~/tawasol.el-programmer.com && php artisan schedule:run >> /dev/null 2>&1
```

### ربط حساب وتجربته

1. ادخل بحساب العميل، مثلًا `sara@tawasol.test`، وافتح https://tawasol.el-programmer.com/settings/notifications
2. اضغط **ربط تيليجرام**، ثم **فتح تيليجرام**، ثم **Start**. الرابط بيشتغل مرة واحدة ولمدة 15 دقيقة.
3. اضغط **إرسال رسالة تجريبية**.
4. افتح [/sara](https://tawasol.el-programmer.com/sara) من نافذة خفية وابعت الفورم. التنبيه يوصل خلال دقيقة تقريبًا.

البوت واحد لكل العملاء، وكل مالك مساحة عمل بيربط تيليجرام بتاعه بنفسه. متاح في كل الباقات.

## 4. التنبيهات اللي بتتبعت على تيليجرام

الأربعة شغالين تلقائيًا بعد الربط، وبيوصلوا بلغة صاحب الحساب. تقدر تقفل أي واحد من جدول **التنبيهات** في نفس الصفحة.

| التنبيه | بيتبعت إمتى | فيه إيه |
|---|---|---|
| **عميل محتمل جديد** | زائر بعت أي فورم من الموقع (الـ spam مش بيتبعت) | نوع الفورم، الموقع، الاسم، الهاتف، الإيميل، أول 200 حرف من الرسالة، وقت الوصول، ورابط العميل |
| **طلب موعد جديد** | زائر طلب موعد. بيتبعت بدل التنبيه الأول، مش معاه | الموقع، الاسم، الموعد المطلوب، الهاتف، الإيميل، الخدمة، أول 200 حرف من الملاحظات، وقت الوصول، ورابط الموعد |
| **حان وقت المتابعة** | جه وقت المتابعة اللي حددته لعميل. مرة واحدة لكل موعد | الاسم، الهاتف، الإيميل، حالة العميل، وقت المتابعة، ورابط العميل |
| **الملخص الأسبوعي** | كل يوم أحد 9 الصبح بتوقيت صاحب الحساب، لو عنده موقع منشور. بيقف لوحده بعد 4 أسابيع من غير زيارات | الزيارات والعملاء مقارنة بالأسبوع اللي قبله، العملاء اللي مستنيين رد، المتابعات المتأخرة، ونصيحة واحدة |

أي خانة الزائر سابها فاضية مش بتظهر، ولو ما كتبش اسمه بيتكتب «زائر».

مثال:

```
عميل محتمل جديد: (نوع الفورم)
الموقع: ...
الاسم: ...
الهاتف: ...
البريد الإلكتروني: ...
الرسالة: ...
وقت الوصول: ...

فتح العميل المحتمل
```

### الخصوصية

- **إخفاء بيانات التواصل:** اختيار في نفس الصفحة بيشيل الهاتف والإيميل من الرسائل.
- **المواقع اللي بتتعامل مع معلومات صحية:** تنبيه الموعد فيه الاسم والوقت المطلوب بس، والباقي جوه لوحة التحكم.

### ردود البوت (مش تنبيهات)

- تأكيد الربط، أو إن الرابط انتهى أو اتستخدم قبل كده.
- الرسالة التجريبية.
- ترحيب لما حد يبعت `/start` من غير رابط، ورسالة مساعدة لأي كلام تاني. البوت مش بيقرا الردود.
- تأكيد الإيقاف لما تبعت `/stop`. عشان ترجّع التنبيهات اضغط **الربط من جديد**.

البوت بيشتغل في المحادثات الخاصة بس، مش في الجروبات.

### اللي مش بيتبعت على تيليجرام

- **تعطّل إحدى قنوات التنبيه:** بيوصل بالإيميل بس، مرة في اليوم على الأكثر.
- **الدفع والاشتراكات وإيقاف المواقع.**
- **أي تنبيه للأدمن:** زي مستخدم جديد أو بلاغ أو دفعة مستنية تأكيد. دول بتتابعهم من صفحات الأدمن.

## 5. لو التنبيه ما وصلش

| المشكلة | الحل |
|---|---|
| مكتوب «تنبيهات تيليجرام غير متاحة بعد» | الـ token أو الـ username ناقص، أو `php artisan optimize` ما اتشغّلش |
| ضغطت **Start** والبوت ما ردش | شغّل `php artisan telegram:set-webhook` تاني، واتأكد إن `APP_URL` بيبدأ بـ `https` |
| الرسالة التجريبية وصلت وتنبيه الفورم لأ | الـ Cron واقف أو `QUEUE_WORK_FROM_SCHEDULER=true` ناقصة. جرّب `php artisan schedule:run` بإيدك |
| حالة القناة **متوقف** | صاحب الحساب بعت `/stop` أو حظر البوت. يفك الحظر ويضغط **الربط من جديد** |
| أي سبب تاني | افتح [سجل الإرسال](https://tawasol.el-programmer.com/settings/notifications/deliveries)، وفيه **إعادة الإرسال** للي فشل |
