# دليل رفع ونشر مشروع Zeus Donuts على استضافة Shared (بدون SSH / Node / Composer)

الدليل ده مخصص لاستضافة **cPanel Shared Hosting** (مثل EgyHosting Start) على افتراض إنه **مفيش SSH ولا Terminal ولا Node ولا Composer على السيرفر**.

---

## 1. تجهيز مجلد `vendor` وملفات الـ Build محلياً (من غير ما تبوّظ بيئة التطوير)

عشان ما تكسرش شغلك المحلي (Pest / Pint / Breeze)، **ما تشغّلش `composer install --no-dev` جوه مجلد المشروع الأساسي مباشرة** (أو لو شغلته، ارجع شغّل `composer install` بعد ما تاخد نسخة).
الأفضل والأأمن إنك تعمل نسخة مؤقتة في مجلد تاني:

1. اتأكد إن `public/build` متولد وجاهز (لو عدلت CSS/JS بعد كده شغّل `npm run build`).
2. انسخ المشروع لمجلد مؤقت خارج المشروع (مثلاً `D:\deploy\zeus-donuts`) باستثناء `.git` و `node_modules` و `.env`. في PowerShell:
   ```powershell
   $src = "D:\laragon\www\Zeus-Donuts"
   $dst = "D:\deploy\zeus-donuts"
   New-Item -ItemType Directory -Force -Path $dst | Out-Null
   robocopy $src $dst /E /XD .git node_modules vendor storage\logs storage\framework\cache\data storage\framework\sessions storage\framework\views .vscode /XF .env .env.backup .phpunit.result.cache
   ```
3. ادخل المجلد المؤقت وشغّل `composer install` للإنتاج فقط:
   ```powershell
   cd D:\deploy\zeus-donuts
   composer install --no-dev --optimize-autoloader
   ```
4. ولّد `APP_KEY` جديد للإنتاج (احفظه عشان تحطه في `.env` على السيرفر):
   ```powershell
   php -r "echo 'base64:'.base64_encode(random_bytes(32)).PHP_EOL;"
   ```
5. اتأكد إن المجلدات دي موجودة جوه `D:\deploy\zeus-donuts\storage\`:
   - `storage/app/public/` (ومش جواه صور تجريبية مش عايزها)
   - `storage/framework/cache/data/`
   - `storage/framework/sessions/`
   - `storage/framework/views/`
   - `storage/logs/`

---

## 2. الملفات اللي تترفع والملفات المستبعدة

اضغط محتويات `D:\deploy\zeus-donuts` في ملف `zeus-donuts.zip`:

- **لازم يترفع:**
  - `app/`, `bootstrap/`, `config/`, `database/`, `public/` (شامل `public/build/` و `public/images/`), `resources/`, `routes/`, `storage/`, `vendor/` (اللي اتبنى بـ `--no-dev`)
  - `artisan`, `composer.json`, `composer.lock`, `.env.production.example`
- **ممنوع يترفع (مستبعد):**
  - `.env` المحلي (فيه بيانات جهازك و `APP_DEBUG=true`)
  - `node_modules/`
  - `.git/`, `.vscode/`, `tests/`
  - ملفات الـ logs والـ cache والـ sessions القديمة جوه `storage/`

---

## 3. الـ Document Root وحماية ملف `.env`

**الحالة المثالية:** لو cPanel بيسمحلك تغير الـ Document Root (مثلاً في Addon Domain أو Domains):
- ارفع الملفات في `/home/USERNAME/zeus-donuts/`
- وجّه الـ Document Root إلى `/home/USERNAME/zeus-donuts/public`

**الحالة البديلة (لو ده الدومين الرئيسي ومش عارف تغير `public_html`):**
**إياك تحط المشروع كله جوه `public_html` وتسيب `.env` مكشوف!** اعمل الآتي:
1. ارفع كل مجلدات Laravel (ما عدا محتوى `public`) في مجلد **بره** `public_html`، مثلاً:
   `/home/USERNAME/zeus-donuts/`
2. انقل **محتويات** مجلد `public/` (بما فيها `.htaccess` و `index.php` و `build/` و `images/`) إلى جوه `/home/USERNAME/public_html/`.
3. عدّل ملف `/home/USERNAME/public_html/index.php` من File Manager وغيّر المسارين دول عشان يشاوروا على `zeus-donuts`:
   ```php
   require __DIR__.'/../zeus-donuts/vendor/autoload.php';
   // ...
   $app = require_once __DIR__.'/../zeus-donuts/bootstrap/app.php';
   ```
   بالطريقة دي `.env` و `vendor/` و `storage/` بره `public_html` ومحدش يقدر يوصلهم من المتصفح نهائياً.

---

## 4. تجهيز ملف `.env` على السيرفر

1. جوه مجلد المشروع (`/home/USERNAME/zeus-donuts/`) انسخ `.env.production.example` وسمّيه `.env`.
2. عدّل القيم جوه `.env`:
   - `APP_KEY=` حط المفتاح اللي ولدته في الخطوة 1.
   - `APP_URL=https://your-domain.com`
   - `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` من cPanel ← **MySQL Databases**.
   - `MAIL_USERNAME` و `MAIL_PASSWORD` (كود الـ 16 حرف بتاع Gmail App Password).
   - `SESSION_SECURE_COOKIE=true` (بعد ما تتأكد إن SSL شغال).

---

## 5. استيراد قاعدة البيانات عبر phpMyAdmin (بدون بيانات Demo)

عشان تطلع ملف `.sql` نضيف فيه الجداول والـ `migrations` بس (من غير يوزرات أو طلبات تجريبية):

1. على جهازك محلياً في Laragon / MySQL، اعمل قاعدة بيانات فاضية جديدة سمّيها مثلاً `zeus_clean`.
2. مؤقتاً عدّل اسم الداتابيز في `.env` المحلي إلى `zeus_clean` وشغّل:
   ```powershell
   php artisan migrate --force
   ```
   *(لو عايز تنقل المنتجات اللي في `ProductSeeder`، شغّل `php artisan db:seed --class=ProductSeeder`؛ ولو عايز تبدأ بمنتجات فاضية وتضيفها من لوحة التحكم، ماتشغلش أي Seeder. ورجّع `.env` المحلي لاسمه القديم بعد ما تخلص).*
3. افتح `http://localhost/phpmyadmin` ← اختار `zeus_clean` ← **Export** ← **Go** عشان تحمّل ملف `zeus_clean.sql`.
4. افتح **phpMyAdmin** جوه **cPanel** على الاستضافة ← اختار قاعدة البيانات اللي عملتها ← **Import** ← ارفع `zeus_clean.sql` ← **Go**.

---

## 6. إنشاء أول حساب Admin (عبر الموقع و phpMyAdmin)

1. افتح موقعك على المتصفح وادخل صفحة التسجيل `/register` وسجل حساب جديد بإيميلك الحقيقي وباسورد قوي.
2. افتح **phpMyAdmin** في cPanel ← اختار جدول `users`.
3. اضغط **Edit** على الصف بتاع حسابك، وعدّل الـ 3 أعمدة دول:
   - `role` ← `admin`
   - `email_verified_at` ← اختار دالة `NOW()` (أو اكتب تاريخ دلوقتي مثل `2026-12-10 17:00:00`)
   - `is_active` ← `1`
4. اضغط **Go**. دلوقتي تقدر تسجل دخول وتفتح `/admin`.

---

## 7. صور المنتجات بدون SSH (`storage:link` عبر Cron Job + حل بديل)

لأن صور المنتجات اللي الأدمن بيرفعها بتتحفظ في `storage/app/public/products/` وبتتعرض عبر `public/storage`:

1. افتح **cPanel ← Cron Jobs**، واعمل Cron مؤقت يشتغل **كل دقيقة (`* * * * *`)** بالأمر ده:
   - لو استخدمت Document Root عادي على `public`:
     ```bash
     /usr/local/bin/php /home/USERNAME/zeus-donuts/artisan storage:link
     ```
   *(ملاحظة: لو نقلت محتوى `public/` إلى `public_html/`، الـ symlink الافتراضي هيشاور على `public/storage` مش `public_html/storage`؛ في الحالة دي استخدم أمر `ln -s` في Cron مؤقت):*
     ```bash
     ln -s /home/USERNAME/zeus-donuts/storage/app/public /home/USERNAME/public_html/storage
     ```
2. استنى دقيقة واحدة، واتأكد من File Manager إن `storage` ظهر جوه `public/` (أو `public_html/`)، **وامسح الـ Cron المؤقت ده فوراً**.

**الحل البديل (لو الاستضافة قافلة الـ Symlinks نهائياً):**
- اطلب من دعم EgyHosting في تذكرة يعملوا الـ symlink ده من عندهم، أو لو مرفوض، تقدر تنسخ محتوى `storage/app/public/products` يدوياً إلى `public_html/storage/products` (بس وقتها أي صورة جديدة تترفع من الأدمن هتحتاج تتنقل أو نعدّل `config/filesystems.php` لاحقاً).

---

## 8. الـ Queue Cron Job (مع `sync` كبديل)

إشعارات الطلبات الجديدة (`NewOrderPlaced`) بتدخل جدول `jobs`.

- **الخيار الأفضل (مع `QUEUE_CONNECTION=database`):**
  في **cPanel ← Cron Jobs** أضف مهمة كل دقيقة (أو كل 5 دقائق لو الاستضافة بتمنع كل دقيقة):
  ```bash
  /usr/local/bin/php /home/USERNAME/zeus-donuts/artisan queue:work --stop-when-empty --tries=3 >/dev/null 2>&1
  ```
- **البديل (لو الـ Cron مقيد أو الإيميلات متأخرة):**
  غيّر في `.env` على السيرفر إلى:
  ```env
  QUEUE_CONNECTION=sync
  ```
  وقتها الإيميل بيتبعت فوراً وقت الـ Checkout (الزبون بيستنى ~1-3 ثواني زيادة وقت الطلب، ومش محتاج Cron للـ Queue).

---

## 9. النسخ الاحتياطي والتحديثات والرجوع (Backups, Updates, Rollback)

- **النسخ الاحتياطي (Backups):**
  1. **قاعدة البيانات:** من cPanel ← **Backup Wizard** (أو Export من phpMyAdmin) أسبوعياً.
  2. **صور المنتجات:** حمّل مجلد `storage/app/public/products/` من File Manager مع كل نسخة احتياطية.
- **التحديثات (Updates):**
  1. لو فيه تعديل CSS/JS شغّل `npm run build` محلياً، ولو فيه مكتبات PHP جديدة اعمل `composer install --no-dev --optimize-autoloader` في المجلد المؤقت.
  2. ارفع الملفات المعدلة فقط (أو `app/`, `resources/`, `public/build/`, `vendor/` لو اتغيرت).
  3. لو فيه migrations جديدة، شغّلها بـ Cron مؤقت:
     `/usr/local/bin/php /home/USERNAME/zeus-donuts/artisan migrate --force` وامسح الـ Cron بعد ما يشتغل مرة.
- **الرجوع للخلف (Rollback):**
  1. احتفظ دايماً بآخر نسخة `.zip` شغالة وآخر ملف `.sql` قبل أي تحديث.
  2. لو حصلت مشكلة: رجّع ملفات النسخة القديمة عبر File Manager، ولو التحديث كان فيه migration، رجّع قاعدة البيانات من ملف الـ `.sql` عبر phpMyAdmin.
