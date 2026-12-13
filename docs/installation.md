# تثبيت المشروع محليًا على Laragon

هذا الدليل يجهز نسخة تطوير محلية. لا تنسخ إعدادات `root` أو `APP_DEBUG=true` إلى الإنتاج.

## المتطلبات

- Laragon مع MySQL 8 وPHP 8.3.
- تفعيل امتدادات PHP: `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `gd`, `ctype`, `curl`, `dom`, `filter`, `hash`, `session`, `tokenizer`, و`xml`.
- Composer 2 وNode.js/npm متوافقان مع Vite 7.
- قاعدة بيانات اسمها `ibrolap` بترميز `utf8mb4`.

تحقق من نسخة PHP والامتدادات من الطرفية نفسها التي ستشغل الأوامر:

```powershell
php -v
php -m
composer --version
node --version
npm --version
```

إذا لم يظهر `gd` أو `pdo_mysql`، فعّلهما من إعدادات PHP في Laragon ثم أعد تشغيله.

## خطوات التثبيت

افتح PowerShell في مجلد المشروع. إذا كان `.env` موجودًا فلا تستبدله؛ انسخ القالب فقط عند التثبيت الأول:

```powershell
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
composer install
npm ci
```

عدّل `.env` ليتضمن عنوان الموقع المحلي الفعلي، واسم قاعدة `ibrolap` وبيانات MySQL التي ضبطتها في Laragon. إعداد `.env.example` يستخدم `root` محليًا فقط؛ إذا كان لحسابك كلمة مرور فأضفها إلى `DB_PASSWORD`.

أنشئ مفتاح التطبيق، وشغّل migrations، واربط ملفات الصور، ثم أنشئ حساب المدير الأول:

```powershell
php artisan key:generate
php artisan migrate
php artisan storage:link
php artisan admin:create
npm run build
```

أمر `admin:create` تفاعلي؛ يطلب الاسم والبريد وكلمة مرور من 12 محرفًا على الأقل. لا تضع كلمة المرور ضمن أمر الطرفية أو ملف المشروع.

إذا كان `public/storage` موجودًا مسبقًا، تأكد أن هدفه `storage/app/public` ولا تنشئ رابطًا ثانيًا. عند تعذر إنشاء الرابط في Windows، شغّل الطرفية بصلاحيات تسمح بإنشاء symlink أو فعّل Developer Mode. بديل Laragon هو Junction من مجلد المشروع:

```powershell
New-Item -ItemType Junction -Path .\public\storage -Target .\storage\app\public
```

## فتح الموقع

إما أن تضبط Laragon Virtual Host ليشير إلى مجلد `public`، أو شغّل خادم التطوير:

```powershell
php artisan serve
```

افتح عنوان `APP_URL` الظاهر في `.env`. للبناء أثناء التطوير يمكن تشغيل `composer run dev`؛ هذا الأمر يشغّل خادم Laravel والـQueue وVite معًا، وهو إعداد تطوير فقط.

تحقق من إعداد الجدولة:

```powershell
php artisan schedule:list
```

للتشغيل المحلي، افتح نافذة طرفية مستقلة وشغّل `php artisan schedule:work`. خطوات Task Scheduler لخادم Windows موجودة في [دليل التشغيل](operations.md).

بعد تسجيل الدخول، افتح إعدادات الموقع وأضف رقم واتساب العمل بصيغة دولية. من الإعدادات نفسها أضف معلومات الاتصال والشعار عند الحاجة.

## قاعدة البيانات

`php artisan migrate` ينشئ جداول التطبيق وجداول sessions/cache/queue. إذا كانت migrations قد شُغّلت على `ibrolap` سابقًا، فسيطبق Laravel التغييرات غير المسجلة فقط. لا تستخدم `migrate:fresh` على قاعدة تحتوي بيانات تريد الاحتفاظ بها.

## تحديث نسخة محلية

```powershell
composer install
npm ci
php artisan migrate
php artisan storage:link
npm run build
```

إذا تغيرت إعدادات `.env` بعد عمل `config:cache`، شغّل `php artisan optimize:clear` قبل إعادة فتح الموقع.
