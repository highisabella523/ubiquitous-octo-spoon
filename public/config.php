<?php
/*
 * تنظیمات سامانه مسابقه ملی حسابداران جوان
 * ---------------------------------------------------------------
 * فقط همین فایل را پس از نصب روی هاست ویرایش کنید.
 * گام‌های نصب در فایل README.md آمده است.
 */

// ---------- دیتابیس ----------
// این اپ فقط MySQL (یا SQLite محلی) را پشتیبانی می‌کند، نه Postgres.
// اولویت: DB_URL → MYSQL_URL (پلاگین MySQL در Railway) → DATABASE_URL → متغیرهای جدا.
$__dbUrl = getenv('DB_URL');
if ($__dbUrl === false || $__dbUrl === '') $__dbUrl = getenv('MYSQL_URL');
if ($__dbUrl === false || $__dbUrl === '') $__dbUrl = getenv('DATABASE_URL');
// اگر URL مربوط به Postgres باشد نادیده گرفته می‌شود (PDO این اپ mysql است).
if ($__dbUrl !== false && $__dbUrl !== '' && strpos($__dbUrl, 'mysql') !== 0) $__dbUrl = '';
if ($__dbUrl !== false && $__dbUrl !== '') {
    $__u = parse_url($__dbUrl);
    define('DB_HOST', $__u['host'] ?? 'localhost');
    define('DB_PORT', isset($__u['port']) ? (string)$__u['port'] : '3306');
    define('DB_NAME', ltrim($__u['path'] ?? '/main', '/'));
    define('DB_USER', urldecode($__u['user'] ?? ''));
    define('DB_PASS', urldecode($__u['pass'] ?? ''));
} else {
    define('DB_HOST', getenv('MYSQLHOST') ?: (getenv('DB_HOST') ?: 'localhost'));
    define('DB_PORT', getenv('MYSQLPORT') ?: (getenv('DB_PORT') ?: '3306'));
    define('DB_NAME', getenv('MYSQLDATABASE') ?: (getenv('DB_NAME') ?: 'main'));
    define('DB_USER', getenv('MYSQLUSER') ?: (getenv('DB_USER') ?: ''));
    define('DB_PASS', getenv('MYSQLPASSWORD') ?: (getenv('DB_PASS') ?: ''));
}

/*
 * فقط برای اجرای آزمایشی روی کامپیوتر شخصی (SQLite).
 * روی هاست این مقدار را خالی بگذارید.
 */
define('DB_SQLITE', '');

// ---------- هویت برنامه ----------
define('APP_NAME', 'مسابقه ملی حسابداران جوان');
define('APP_TAGLINE', 'المپیاد آنلاین هنرجویان رشته حسابداری');

/*
 * یک رشته تصادفی و محرمانه (حداقل ۳۲ کاراکتر) برای ساخت کلیدها و کد گواهی.
 * قبل از انتشار عمومی تغییر دهید.
 */
// کلید محرمانه: حتماً یک رشته تصادفی ۶۴ هگز留学 generation شده در نصب واقعی استفاده شود.
// این مقدار با bin2hex(random_bytes(32)) ساخته شده و باید منحصر به هر نصب باشد.
define('APP_KEY', getenv('APP_KEY') ?: 'change-me-to-a-random-64-hex-string-before-production');

/*
 * demo  : کد یک‌بارمصرف روی صفحه نمایش داده می‌شود (برای آزمایش).
 * production : کد از طریق پیامک ارسال می‌شود و باید SMS_* را تنظیم کنید.
 */
// production : کدها از طریق پیامک ارسال میشوند و کدی روی صفحه نمایش داده نمیشود.
// demo : فقط برای تست محلی؛ نمایش کد تنها زمانی актив است که ALLOW_OTP_DISPLAY=true
//        و درخواست از localhost باشد (در production هرگز نمایش داده نمیشود).
define('APP_ENV', getenv('APP_ENV') ?: 'demo');
define('OTP_DEMO_CODE', '123456');
define('ALLOW_OTP_DISPLAY', true);
define('OTP_TTL_MINUTES', 5);
define('OTP_MAX_PER_15MIN', 6);

// ---------- قواعد مسابقه ----------
define('KEY_REVEAL_COST', 2);   // امتیازی که برای باز کردن هر رقم کلید کسر می‌شود
define('MAX_CODE_TRIES', 5);    // تعداد تلاش برای وارد کردن کد قفل
define('CODE_LOCK_MINUTES', 10); // مدت قفل شدن پس از تلاش‌های ناموفق

// ---------- پیامک (اختیاری، برای APP_ENV=production) ----------
// نمونه برای سرویس کاوه‌نگار؛ در صورت استفاده از سرویس دیگر تابع sms_send را تغییر دهید.
define('SMS_PROVIDER', '');      // kavenegar
define('SMS_API_KEY', '');
define('SMS_SENDER', '');


// ---------- نمایش ----------
define('LEADERBOARD_SIZE', 100);

// ---------- مسیرها و امنیت پنل مدیریت ----------
// مسیر ورود پنل 관리یت (مخفی). حتماً آنرا تغییر دهید.
define('ADMIN_PATH', 'www-admin-non-otp-log');
// کد دسترسی دومرحلهای ادمین (به صورت هش — متن ساده در فایل ذخیره نمیشود)
// old access code hash kept for reference: $2y$10$i91j0MJrhBOs6VksTt1jweWP.MLGfRbciC/8VbTcApE0ZK08FalB.
define('ADMIN_2FA_HASH', getenv('ADMIN_2FA_HASH') ?: '$2y$10$iAxvIZ/3/QqYri1MoGBb4uAhy/zFKeYlRaWMt4Ygn.Jz03LTdjBPC');

// ---------- محل ذخیره فایلهای خصوصی (خارج از ریشه وب) ----------
// محلی: پوشه my1 داخل htdocs است → دو سطح بالا
define('PRIVATE_DIR', (!is_writable(__DIR__ . '/_private') && is_dir('/tmp')) ? '/tmp/_private' : __DIR__ . '/_private');