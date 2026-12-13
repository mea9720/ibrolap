# نشر الإنتاج

هذا الدليل يصف نشر Laravel 12 على Linux مع PHP-FPM وNginx/Apache. يمكن تشغيل Laragon لشبكة داخلية، لكن إعداد الإنتاج يجب أن يفرض HTTPS ويخدم `public/` فقط.

## متطلبات الخادم

- PHP 8.3 مع الامتدادات المذكورة في [دليل التثبيت](installation.md)، وبالأخص `pdo_mysql` و`gd`.
- Composer 2، MySQL 8، وNode.js/npm أثناء بناء الأصول. لا يحتاج خادم الويب إلى Node بعد نشر `public/build`.
- اسم نطاق وشهادة TLS، وCron للمجدول. أضف Supervisor/مدير خدمات إذا بدأت باستخدام وظائف Queue.
- قاعدة بيانات `ibrolap` بترميز `utf8mb4_unicode_ci`، ومستخدم تطبيق خاص بصلاحيات قاعدة البيانات المطلوبة فقط؛ لا تستخدم MySQL `root`.

## جذر الويب والصلاحيات

اجعل DocumentRoot هو `<release>/public` فقط. في Nginx استخدم `try_files $uri $uri/ /index.php?$query_string` ومرّر ملفات PHP إلى PHP-FPM. في Apache فعّل `mod_rewrite` واترك `.htaccess` في `public/` فعالًا. لا تجعل جذر الموقع يشير إلى مجلد المشروع؛ سيكشف ملفات مثل `.env`.

اسمح لمستخدم PHP بكتابة `storage/` و`bootstrap/cache/` فقط، مثلًا على توزيعة تستخدم مجموعة `www-data`:

```sh
sudo chgrp -R www-data storage bootstrap/cache
sudo chmod -R ug+rwX storage bootstrap/cache
```

احفظ `.env` خارج Git بصلاحية قراءة لحساب النشر وPHP فقط. استخدم [قالب الإنتاج](.env.production.example)، غيّر كل قيمة `CHANGE_ME`، ولا تنشر هذا الملف كـ`.env.production` ثابت عبر Git.

## أول نشر

نفّذ من مجلد الإصدار الفعلي. لا تستخدم `composer run setup` في الإنتاج؛ فهو مخصص للتهيئة وقد ينفذ migrations تلقائيًا.

1. انسخ الإصدار، وثبّت `.env` و`storage/` الدائمين، واضبط `APP_URL` على النطاق مع `https://`.
2. ثبّت الاعتمادات وأنتج ملفات Vite:

   ```sh
   composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader
   npm ci
   npm run build
   ```

   يمكن تنفيذ `npm ci` و`npm run build` في CI ثم نقل `public/build/` بدل تثبيت Node على خادم الويب.

3. أنشئ مفتاح التشفير مرة واحدة فقط:

   ```sh
   php artisan key:generate
   ```

   احتفظ بالمفتاح نفسه في كل إصدار وفي النسخ الاحتياطية. لا تعِد توليده عند تحديث نسخة قائمة.

4. خذ نسخة احتياطية من قاعدة البيانات والملفات قبل ترحيل قاعدة الإنتاج، ثم فعّل وضع الصيانة عند الحاجة:

   ```sh
   php artisan down
   php artisan migrate --force
   php artisan storage:link
   ```

   تخطّ خطوة `storage:link` إذا كان الرابط موجودًا وصحيحًا. migrations آمنة للتشغيل المتكرر؛ لا تستخدم `migrate:fresh` على بيانات حية.

5. امسح ملفات تحسين إصدار سابق وأعد بناء cache للإصدار الحالي:

   ```sh
   php artisan optimize:clear
   php artisan optimize
   ```

   بعد cache الإعدادات، يجب أن تكون استدعاءات `env()` في ملفات `config/` فقط. لا تتطلب هذه الخطوة مسح cache البيانات يدويًا؛ التطبيق يبطل cache الكتالوج عند التغييرات.

6. أنشئ أول مدير من اتصال SSH/طرفية محمية إذا لم يكن موجودًا:

   ```sh
   php artisan admin:create
   ```

7. تحقق من `/up` و`/products` و`/offers` و`/sitemap.xml` و`/robots.txt`، وافحص `storage/logs/laravel.log`. اضبط رقم واتساب من إعدادات الإدارة، ثم أخرج الموقع من الصيانة:

   ```sh
   php artisan up
   ```

8. ثبّت Cron للمجدول حسب [دليل التشغيل](operations.md#جدولة-مزامنة-العروض). أضف worker مراقبًا فقط عند وجود وظائف Queue.

## كل عملية نشر لاحقة

1. شغّل الاختبارات وبناء Vite في CI قبل تبديل الإصدار.
2. احتفظ بنسخة احتياطية قبل أي migration قد يغير البيانات.
3. نفذ خطوات `composer install` ورفع `public/build/`، ثم `php artisan migrate --force` عند وجود migrations جديدة.
4. نفّذ `php artisan optimize:clear` ثم `php artisan optimize` على الإصدار الجديد.
5. شغّل `php artisan queue:restart` إذا كان worker يعمل؛ يجب أن يعيده مدير الخدمات تلقائيًا.
6. تحقق من الفحوصات وفعّل الإصدار. احتفظ بالإصدار السابق وقاعدة بيانات قابلة للاستعادة حتى تتأكد من نجاح النشر.

استخدم وضع الصيانة فقط خلال الجزء الذي لا يمكن تنفيذه دون إيقاف الكتابة أو الطلبات. لا تستبدل `APP_KEY` ولا تحذف `storage/app/public` عند تنظيف إصدار قديم.

## إعدادات الإنتاج الأساسية

- `APP_ENV=production`, `APP_DEBUG=false`, و`APP_URL=https://<domain>`.
- `SESSION_SECURE_COOKIE=true` خلف HTTPS، و`SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=database` كما في القالب.
- شغّل TLS، ولا تعرض Stack trace أو ملفات `.env` للمستخدمين.
- إعداد `MAIL_MAILER=smtp` في القالب مثال؛ أدخل بيانات مزود بريد فعليًا قبل الاعتماد على استعادة كلمة المرور بالبريد.

توصيات cache والإعدادات وإطفاء debug مبنية على [دليل نشر Laravel 12](https://laravel.com/docs/12.x/deployment).
