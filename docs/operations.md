# الجدولة والـQueue والتخزين

## جدولة مزامنة العروض

المشروع يسجل `offers:sync-statuses` كل دقيقة في `routes/console.php`. يفعّل العروض التي بدأ وقتها وينهي المنتهية. يعتمد عرض العروض على نافذة UTC في قاعدة البيانات حتى لو تأخر المجدول؛ المزامنة تحافظ على حالات الإدارة.

تحقق من المهمة يدويًا:

```sh
php artisan schedule:list
php artisan schedule:run
php artisan offers:sync-statuses
```

### Linux

أضف Cron entry واحدة للمستخدم الذي يملك المشروع، واستبدل المسار وPHP بمسارات الخادم:

```cron
* * * * * cd /var/www/ibrolap/current && /usr/bin/php artisan schedule:run >> /dev/null 2>&1
```

تحقق أن Cron يعمل بحساب لديه وصول إلى `.env` وكتابة `storage` و`bootstrap/cache` واتصال قاعدة البيانات.

### Windows وLaragon

في Task Scheduler أنشئ مهمة تعمل كل دقيقة:

1. **Program/script:** مسار `php.exe` الذي يستخدمه Laragon، مثل `C:\laragon\bin\php\php-8.3.x-Win32-vs16-x64\php.exe`.
2. **Add arguments:** `"C:\path\to\ibrolap\artisan" schedule:run`.
3. **Start in:** مجلد المشروع `C:\path\to\ibrolap`.
4. اجعل المشغل يوميًا مع تكرار المهمة كل دقيقة إلى أجل غير مسمى، وفعل خيار التشغيل بعد تفويت موعد مجدول.
5. شغّل المهمة بالحساب نفسه الذي يملك صلاحيات ملفات المشروع واتصال MySQL.

للتطوير المحلي فقط، `php artisan schedule:work` يشغّل المجدول باستمرار في الطرفية.

## Queue

الاتصال الافتراضي هو `database` وجدولا `jobs` و`failed_jobs` ينشئهما Laravel ضمن migrations الأساسية. لا توجد حاليًا وظائف خلفية ضرورية لتصفح الكتالوج أو مزامنة العروض؛ المجدول يشغّل أمر العروض مباشرة. شغّل worker عندما تضيف وظائف تستخدم Laravel Queue.

لتجربة worker يدويًا:

```sh
php artisan queue:work database --sleep=3 --tries=3 --timeout=60
```

إعداد اتصال database الحالي ينتظر 90 ثانية قبل إعادة الوظيفة (`retry_after`)، لذلك أبقِ `--timeout` أقصر من ذلك. في الإنتاج استخدم Supervisor أو مدير خدمات مكافئًا لإعادة تشغيل العامل عند خروجه. مثال Supervisor على Linux:

```ini
[program:ibrolap-queue]
command=/usr/bin/php /var/www/ibrolap/current/artisan queue:work database --sleep=3 --tries=3 --timeout=60
directory=/var/www/ibrolap/current
user=www-data
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
stopwaitsecs=90
redirect_stderr=true
stdout_logfile=/var/log/supervisor/ibrolap-queue.log
```

بعد تعديل كود الوظائف أو النشر، أعد تشغيل العامل بسلاسة:

```sh
php artisan queue:restart
```

تعرض `php artisan queue:failed` الوظائف الفاشلة، ويمكن إعادة تشغيلها بعد معالجة السبب باستخدام `php artisan queue:retry all`.

## تخزين الصور والملفات

- خدمة الصور تحفظ WebP في قرص `public` تحت `storage/app/public`.
- أنشئ الرابط `public/storage` بواسطة `php artisan storage:link`، وتأكد أن خادم الويب لا يخدم جذر المشروع بدل `public/`.
- اجعل `storage/` و`bootstrap/cache/` قابلين للكتابة لحساب PHP فقط. لا تستخدم صلاحية `777`.
- في نشر بإصدارات منفصلة، أبقِ `storage/` مشتركًا بين الإصدارات حتى لا تختفي الصور القديمة عند النشر.
- انسخ `storage/app/public/` احتياطيًا مع قاعدة البيانات. ملف قاعدة البيانات وحده لا يشمل الصور.

المراجع الرسمية: [Task Scheduling](https://laravel.com/docs/12.x/scheduling)، [Queues](https://laravel.com/docs/12.x/queues)، و[File Storage](https://laravel.com/docs/12.x/filesystem#the-public-disk).
