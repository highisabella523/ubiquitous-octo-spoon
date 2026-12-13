# quiz-runtime (Railway)

اجرای اپ PHP سامانه مسابقه روی Node با PHP استاتیک.

## ساختار
- `server.js` — پروکسی Node به PHP
- `fetch-php.js` / `postinstall` — دانلود PHP استاتیک لینوکسی در بیلد
- `public/` — اپ PHP (نسخه 12.8.5 + گارد IP + اصلاح هدر)

## دیپلوی روی Railway
1. این ریپو را به Railway وصل کنید (Deploy from GitHub repo).
2. Railway خودش `npm install` و `npm start` را اجرا می‌کند؛ `postinstall` باینری PHP را دانلود می‌کند.
3. متغیرهای محیطی را تنظیم کنید:
   - `DB_URL` (مثلاً `mysql://user:pass@host:3306/dbname`) یا `DB_HOST`/`DB_PORT`/`DB_NAME`/`DB_USER`/`DB_PASS`
   - `APP_KEY` — ۶۴ کاراکتر هگز تصادفی (`bin2hex(random_bytes(32))`)
   - `APP_ENV` = `production` (برای آزمون واقعی) یا `demo` (تست)
   - `ADMIN_2FA_HASH` (اختیاری، هش کد دسترسی ادمین)
4. PORT را خود Railway تنظیم می‌کند؛ `server.js` از `process.env.PORT` استفاده می‌کند.

## هشدار
- رمزها و کلید محرمانه در این ریپو نیستند و باید از طریق Environment Variables تنظیم شوند.
- `APP_ENV=demo` کد یک‌بارمصرف را نمایش می‌دهد؛ در آزمون واقعی حتماً `production`.
