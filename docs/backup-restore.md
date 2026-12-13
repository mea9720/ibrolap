# النسخ الاحتياطي والاستعادة

يجب أن يحتوي النسخ الاحتياطي المتكامل على **قاعدة البيانات** و**ملفات `storage/app/public`** ونسخة محمية من `.env` تتضمن `APP_KEY`. احفظه مشفرًا خارج خادم التطبيق، ولا تضع كلمات مرور قاعدة البيانات في Git أو في سطر أوامر محفوظ بسجل الطرفية.

## عناصر النسخة

1. قاعدة `ibrolap` كاملة، بما فيها جداول المنتجات والأسعار والعروض والمستخدمين وsessions/cache/jobs.
2. `storage/app/public/` التي تحتوي صور المنتجات والشعار.
3. ملف `.env` ومفتاح `APP_KEY` محفوظان بتشفير وصلاحيات مقيدة؛ المفتاح مطلوب لفك البيانات التي أنشأها التطبيق.
4. رقم إصدار التطبيق وملفي `composer.lock` و`package-lock.json`. يمكن إعادة تثبيت `vendor/` و`node_modules/` من ملفات القفل.

## MySQL على Linux

أنشئ ملف عميل MySQL في مسار خاص مثل `/etc/ibrolap/backup.cnf`:

```ini
[client]
host=127.0.0.1
user=ibrolap_backup
password=CHANGE_ME
```

اجعل قراءته مقتصرة على مستخدم مهمة النسخ (`chmod 600`). بعدها أنشئ النسخة:

```bash
set -euo pipefail
umask 077
mkdir -p /var/backups/ibrolap
stamp=$(date -u +%Y-%m-%dT%H%M%SZ)
mysqldump --defaults-extra-file=/etc/ibrolap/backup.cnf --single-transaction --routines --triggers --events --hex-blob --default-character-set=utf8mb4 ibrolap | gzip > "/var/backups/ibrolap/db-$stamp.sql.gz"
tar -czf "/var/backups/ibrolap/uploads-$stamp.tar.gz" -C storage/app/public .
```

تأكد أن كل أمر انتهى برمز نجاح. شغّل سكربت النسخ من Cron يوميًا بوقت منخفض الاستخدام (مثل 02:00 بتوقيت الرياض)، ثم ارفع الملفات إلى وجهة احتياطية منفصلة ومشفرة. نفّذ سياسة احتفاظ، مثل 30 نسخة يومية و12 نسخة شهرية، على الوجهة الاحتياطية بعد التأكد من نجاح الرفع.

## Laragon وWindows

من PowerShell في مجلد المشروع، مع وجود `mysqldump.exe` ضمن PATH أو استخدام مساره الكامل. احفظ النسخ خارج مجلد المشروع حتى لا تضاف نسخة قاعدة البيانات إلى Git:

```powershell
$stamp = Get-Date -Format 'yyyy-MM-dd-HHmmss'
$backupDir = Join-Path $env:USERPROFILE 'Documents\IbroLapBackups'
New-Item -ItemType Directory -Force -Path $backupDir | Out-Null
$databaseDump = Join-Path $backupDir "db-$stamp.sql"
& mysqldump --single-transaction --routines --triggers --events --hex-blob --default-character-set=utf8mb4 --host=127.0.0.1 --user=root "--result-file=$databaseDump" ibrolap
if ($LASTEXITCODE -ne 0) { throw 'mysqldump failed' }
Compress-Archive -Path .\storage\app\public -DestinationPath (Join-Path $backupDir "uploads-$stamp.zip") -CompressionLevel Optimal
```

إذا كان حساب MySQL يتطلب كلمة مرور، شغّل `mysqldump` تفاعليًا باستخدام `-p` أو ملف إعداد MySQL محمي بصلاحيات Windows؛ لا تمرر كلمة المرور ضمن الأمر ولا تحفظ النسخ في مجلد متاح عبر الويب. انقل الملفات من الجهاز إلى وسيط أو مخزن منفصل، ثم شفّرها.

لجدولة النسخ على Windows، احفظ أوامر PowerShell أعلاه في ملف خاص خارج المشروع، ثم أنشئ مهمة يومية في Task Scheduler عند وقت مناسب (مثل 02:00). اضبط **Program/script** على `powershell.exe` و**Add arguments** على `-NoProfile -File "C:\path\to\ibrolap-backup.ps1"`. شغّلها بحساب خدمة محدود، وفعل التشغيل بعد تفويت الموعد، ثم ارفع الملفات مشفرة إلى مخزن خارج الجهاز.

## التوقيت والاتساق

جدول ليلي في وقت انخفاض الاستخدام، ونسخة منفصلة قبل كل release فيه migration. لتطابق قاعدة البيانات والملفات معًا، فعّل وضع الصيانة لفترة النسخ أو استخدم snapshots متناسقة من قاعدة البيانات ومجلد الرفع. مجلد قاعدة البيانات المحلي في Laragon ليس نسخة احتياطية خارجية.

## الاستعادة

اختبر الاستعادة دوريًا على بيئة منفصلة، وبنسخة التطبيق المطابقة للبيانات. قبل استبدال قاعدة حية خذ نسخة من حالتها الحالية، ثم استعد إلى قاعدة فارغة/معزولة باستخدام حساب لديه صلاحيات كتابة؛ لا تستخدم حساب النسخ الاحتياطي للقراءة فقط. على خادم Linux أنشئ ملفًا محميًا منفصلًا مثل `/etc/ibrolap/restore.cnf` لحساب الاستعادة، ثم:

```bash
set -euo pipefail
php artisan down
mkdir -p storage/app/public
gunzip -c /var/backups/ibrolap/db-<timestamp>.sql.gz | mysql --defaults-extra-file=/etc/ibrolap/restore.cnf ibrolap
tar -xzf /var/backups/ibrolap/uploads-<timestamp>.tar.gz -C storage/app/public
php artisan storage:link
php artisan optimize:clear
php artisan optimize
php artisan queue:restart
php artisan up
```

استعد ملف `.env` المطابق، بما فيه `APP_KEY`، وصحح ملكية `storage/` و`bootstrap/cache/` لحساب PHP. على Laragon فك أرشيف الصور باستخدام `Expand-Archive -Path C:\IbroLapBackups\uploads-<timestamp>.zip -DestinationPath .\storage\app`، واستورد SQL من نافذة `cmd.exe` كما في الأمر أدناه. إذا كانت كلمة مرور MySQL مطلوبة أضف `-p` لتُطلب تفاعليًا.

بعد الاستعادة تحقق من `/up`، تسجيل دخول الإدارة، صور المنتجات، الأسعار والعروض، وروابط واتساب. لا توصل نسخة الاختبار المستعادة بخدمة البريد أو الدومين العام قبل مراجعة إعداداتها. على Windows نفّذ استيراد SQL من نافذة `cmd.exe` (لأن `<` لإعادة التوجيه غير متاح كأمر في PowerShell):

```bat
mysql -h 127.0.0.1 -u root ibrolap < "C:\IbroLapBackups\db-<timestamp>.sql"
```

أضف `-p` إذا كان لحساب MySQL كلمة مرور، واستورد فقط إلى قاعدة فارغة أو قاعدة قررت استبدالها.
