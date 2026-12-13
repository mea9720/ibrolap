# IbroLap Electronics Catalog

متجر كتالوج إلكترونيات عربي مبني على Laravel 12، يعرض الأسعار والعروض ويتيح مقارنة المنتجات والتواصل عبر واتساب. لا يتضمن الدفع أو سلة مشتريات.

## البدء محليًا

راجع [دليل التثبيت في Laragon](docs/installation.md) لإعداد PHP وMySQL، تشغيل migrations، إنشاء مدير النظام، وربط الصور.

## التشغيل والإنتاج

- [الجدولة والـQueue والتخزين](docs/operations.md)
- [النشر على خادم إنتاج](docs/deployment.md)
- [النسخ الاحتياطي والاستعادة](docs/backup-restore.md)
- [قالب متغيرات الإنتاج](docs/.env.production.example)

## الأدوات

- Laravel 12 وPHP 8.3+
- MySQL 8+
- Blade وTailwind CSS وAlpine.js وVite
- Intervention Image مع GD لتحسين الصور إلى WebP

تُحفظ الصور العامة في `storage/app/public`، ويجب أن يشير مجلد الويب إلى `public/` فقط.
# ibrolap
