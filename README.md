# quiz-runtime (Railway)

اجرای اپ PHP سامانه مسابقه روی Node با PHP استاتیک.

## ساختار
- `server.js` — پروکسی Node به PHP
- `fetch-php.js` / `postinstall` — دانلود PHP استاتیک لینوکسی در بیلد
- `public/` — اپ PHP (نسخه 12.8.5 + گارد IP + اصلاح هدر)

## دیپلوی روی Railway
1. این ریپو را به Railway وصل کنید (Deploy from GitHub repo).
2. Railway خودش `npm install` و `npm start` را اجرا می‌کند؛ `postinstall` باینری PHP را دانلود می‌کند.
3. در Railway یک پلاگین **MySQL** بسازید (Postgres کار نمی‌کند؛ این اپ PDO MySQL است) و همین سرویس را به آن وصل کنید. `config.php` خودش این متغیرها را می‌شناسد:
   - `MYSQL_URL` یا `MYSQLHOST`/`MYSQLPORT`/`MYSQLDATABASE`/`MYSQLUSER`/`MYSQLPASSWORD` (که پلاگین Railway می‌دهد)
   - یا اگر خودتان URL بدهید: `DB_URL` (مثلاً `mysql://user:pass@host:3306/dbname`)
   - ترتیب اولویت: `DB_URL` → `MYSQL_URL` → `DATABASE_URL` (فقط اگر mysql باشد) → متغیرهای جدا
4. بقیه‌ی متغیرها:
   - `APP_KEY` — ۶۴ کاراکتر هگز تصادفی (`bin2hex(random_bytes(32))`)
   - `APP_KEY` — ۶۴ کاراکتر هگز تصادفی (`bin2hex(random_bytes(32))`)
   - `APP_ENV` = `production` (برای آزمون واقعی) یا `demo` (تست)
   - `ADMIN_2FA_HASH` (اختیاری، هش کد دسترسی ادمین)
4. PORT را خود Railway تنظیم می‌کند؛ `server.js` از `process.env.PORT` استفاده می‌کند.

## هشدار
- رمزها و کلید محرمانه در این ریپو نیستند و باید از طریق Environment Variables تنظیم شوند.
- `APP_ENV=demo` کد یک‌بارمصرف را نمایش می‌دهد؛ در آزمون واقعی حتماً `production`.
