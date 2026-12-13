<?php
/*
 * هسته سامانه: اتصال دیتابیس، ابزارها، احراز هویت، منطق مسابقه و قالب صفحات
 */

require_once __DIR__ . '/config.php';

date_default_timezone_set('Asia/Tehran');
mb_internal_encoding('UTF-8');

// جلوگیری از نمایش جزئیات خطا/استکتر이스 به کاربر (سختسازی امنیتی)
if (PHP_SAPI !== 'cli') {
    @ini_set('display_errors', '0');
    @ini_set('log_errors', '1');
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    $secure = is_https();
    @ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => $secure,
    ]);
    session_name(defined('ADMIN_ENTRY') ? 'MJZ_ADMIN' : 'MJZ_SESSION');
    session_start();
}

if (PHP_SAPI !== 'cli' && !headers_sent()) {
    if (function_exists('header_remove')) header_remove('X-Powered-By');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: same-origin');
    header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self' data:; object-src 'none'; base-uri 'self'; frame-ancestors 'self'");
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
}

// هندلر سراسری خطا: خطاها را در لاگ مینویسد و یک صفحه ساده بدون جزئیات نشان میدهد
if (PHP_SAPI !== 'cli' && !defined('TEST_MODE')) {
    set_exception_handler(function ($ex) {
        if (function_exists('error_log')) error_log('Uncaught: ' . $ex->getMessage() . ' @ ' . $ex->getFile() . ':' . $ex->getLine());
        if (!headers_sent()) http_response_code(500);
        echo '<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><title>خطا</title></head><body style="font-family:Tahoma;padding:40px">';
        echo '<h1>مشکلی پیش آمد</h1><p>لطفاً کمی بعد دوباره تلاش کنید.</p></body></html>';
    });
}

class RedirectSignal extends Exception
{
    public $url;
    public function __construct($url) { parent::__construct('redirect'); $this->url = $url; }
}

/* ------------------------------------------------------------------ *
 *  دیتابیس
 * ------------------------------------------------------------------ */

function db()
{
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;

    if (DB_SQLITE !== '') {
        $pdo = new PDO('sqlite:' . DB_SQLITE, null, null, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->exec('PRAGMA foreign_keys = ON');
        return $pdo;
    }

    $dsn = 'mysql:host=' . DB_HOST . (defined('DB_PORT') && DB_PORT !== '' ? ';port=' . DB_PORT : '') . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    $__opts = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::ATTR_TIMEOUT           => 5,
    ];
    if (defined('PDO::MYSQL_ATTR_SSL_CA')) {
        foreach (['/etc/ssl/certs/ca-certificates.crt', __DIR__ . '/cacert.pem'] as $__ca) {
            if (is_file($__ca)) {
                $__opts[PDO::MYSQL_ATTR_SSL_CA] = $__ca;
                $__opts[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
                break;
            }
        }
    }
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $__opts);
    $pdo->exec("SET time_zone = '+03:30'");
    return $pdo;
}

/* ------------------------------------------------------------------ *
 *  ابزارهای عمومی
 * ------------------------------------------------------------------ */

function e($v)
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function fa($v)
{
    return strtr((string)$v, [
        '0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴',
        '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹',
    ]);
}

function num($v, $decimals = 0)
{
    return fa(number_format((float)$v, $decimals));
}

function rich($html)
{
    $allow = '<p><br><b><strong><i><em><u><ul><ol><li><table><thead><tbody><tr><th><td><caption><code><small><div><span>';
    $html = strip_tags((string)$html, $allow);
    return preg_replace('/<(p|br|b|strong|i|em|u|ul|ol|li|table|thead|tbody|tr|th|td|caption|code|small|div|span)\b[^>]*>/i', '<$1>', $html);
}

function now()
{
    return date('Y-m-d H:i:s');
}

function dt($value)
{
    return $value ? strtotime((string)$value) : null;
}

/* ------------------------------------------------------------------ *
 *  مسیرهای تمیز (clean URLs)
 * ------------------------------------------------------------------ */

/** نقشه نام مسیر به نام صفحه */
function public_slugs()
{
    return [
        'home' => 'home', 'rules' => 'rules', 'register' => 'register', 'login' => 'login',
        'otp' => 'otp', 'captcha' => 'captcha', 'logout' => 'logout', 'leaderboard' => 'leaderboard', 'verify' => 'verify',
        'user' => 'dashboard', 'profile' => 'profile', 'challenge' => 'challenge', 'start' => 'start', 'exam' => 'exam',
        'save-answer' => 'save_answer', 'submit' => 'submit_stage', 'key' => 'key', 'reveal' => 'reveal',
        'unlock' => 'unlock', 'review' => 'review', 'result' => 'result', 'certificate' => 'certificate',
        'event' => 'event',
    ];
}
function admin_slugs()
{
    return [
        'login' => 'login', 'logout' => 'logout', '' => 'dashboard', 'dashboard' => 'dashboard',
        'stages' => 'stages', 'questions' => 'questions', 'question' => 'question',
        'question-toggle' => 'question_toggle', 'question-delete' => 'question_delete',
        'participants' => 'participants', 'participant' => 'participant',
        'participant-action' => 'participant_action', 'export' => 'export',
        'certificate' => 'certificate', 'settings' => 'settings', 'password' => 'password',
        'errors' => 'errors', 'quotas' => 'quotas', 'notifications' => 'notifications',
    ];
}
/** معکوس نقشه: نام صفحه → نام مسیر */
function slug_for($page, $admin = false)
{
    $map = $admin ? admin_slugs() : public_slugs();
    foreach ($map as $slug => $p) if ($p === $page) return $slug;
    return $page;
}

/** آیا rewrite فعال است؟ (پیشفرض: بله؛ در محیط تست بدون rewrite غیرفعال میشود) */
function clean_urls()
{
    return !defined('NO_REWRITE');
}

/** مسیرbase نصب (برای استقرار در ریشه یا زیرپوشه) */
function base_href()
{
    $script = (string)($_SERVER['SCRIPT_NAME'] ?? '/index.php');
    $dir = str_replace('\\', '/', dirname($script));
    if ($dir === '.' || $dir === '/' ) return '/';
    return rtrim($dir, '/') . '/';
}

function url($page = 'home', array $query = [])
{
    if (!clean_urls()) {
        if ($page === 'home' && !$query) return 'index.php';
        return 'index.php?' . http_build_query(array_merge(['page' => $page], $query));
    }
    $slug = slug_for($page, false);
    $path = rtrim(base_href(), '/') . ($slug === 'home' ? '/' : '/' . $slug);
    return $path . ($query ? '?' . http_build_query($query) : '');
}

/** مسیر مخفی پنل的管理یت — قابل تغییر در config.php */
function admin_base_path()
{
    return defined('ADMIN_PATH') ? '/' . trim(ADMIN_PATH, '/') : '/www-admin-non-otp-log';
}

function admin_url($page = 'dashboard', array $query = [])
{
    if (!clean_urls()) {
        return 'admin.php?' . http_build_query(array_merge(['page' => $page], $query));
    }
    $slug = slug_for($page, true);
    $path = rtrim(base_href(), '/') . admin_base_path() . ($slug !== '' ? '/' . $slug : '');
    return $path . ($query ? '?' . http_build_query($query) : '');
}

/** استخراج نام صفحه از مسیر درخواست (rewrite یا مستقیم) */
function route_page($admin = false)
{
    // حالت cls$: ?page=... (مستقیم)
    if (isset($_GET['page']) && $_GET['page'] !== '') {
        return preg_replace('/[^a-z_]/', '', (string)$_GET['page']);
    }
    $uri = parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
    $uri = trim((string)$uri, '/');
    // حذف پیشوند پوشه نصب (مثلاً my1/)
    $base = trim(base_href(), '/');
    if ($base !== '' && strpos($uri, $base) === 0) {
        $uri = trim(substr($uri, strlen($base)), '/');
    }
    $segment = $uri;
    if ($admin) {
        $base = ltrim(admin_base_path(), '/');
        $segment = ($uri === $base || $uri === '') ? '' : preg_replace('#^' . preg_quote($base, '#') . '/#', '', $uri);
        $map = admin_slugs();
    } else {
        $map = public_slugs();
    }
    if (isset($map[$segment])) return $map[$segment];
    // مسیرهای دو بخشی مانند /user/profile → قسمت دوم
    if (strpos($segment, '/') !== false) {
        $parts = explode('/', $segment);
        $last = end($parts);
        if (isset($map[$last])) return $map[$last];
    }
    return $admin ? 'dashboard' : 'home';
}

function redirect($url)
{
    if (defined('TEST_MODE')) throw new RedirectSignal($url);
    header('Location: ' . $url);
    exit;
}

function json_out(array $data, $status = 200)
{
    if (defined('TEST_MODE')) return $data;
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/* محافظت در برابر CSV/Formula Injection: سلولهایی که با = + - @ شروع میشوند
   یا دارای کرجی/نیولایناند را با آپوستروف بیخطر میکند تا در اکسل اجرا نشوند. */
function csv_cell($v)
{
    $s = (string)$v;
    if ($s !== '' && preg_match('/^[\s]*[=+\-@\t\r]/u', $s)) {
        $s = "'" . $s;
    }
    return $s;
}

function post($key, $default = '')
{
    return isset($_POST[$key]) ? (is_array($_POST[$key]) ? $_POST[$key] : trim((string)$_POST[$key])) : $default;
}

function get($key, $default = '')
{
    return isset($_GET[$key]) ? trim((string)$_GET[$key]) : $default;
}

function int_post($key, $default = 0)
{
    return (int)post($key, $default);
}

function valid_national_code($code)
{
    if (!preg_match('/^\d{10}$/', (string)$code)) return false;
    if (preg_match('/^(\d)\1{9}$/', (string)$code)) return false;
    $sum = 0;
    for ($i = 0; $i < 9; $i++) $sum += ((int)$code[$i]) * (10 - $i);
    $r = $sum % 11;
    $check = (int)$code[9];
    return $r < 2 ? $check === $r : $check === 11 - $r;
}

function valid_mobile($mobile)
{
    return (bool)preg_match('/^09\d{9}$/', (string)$mobile);
}

/* آیا نمایش کد OTP روی صفحه مجاز است؟ فقط در حالت توسعه و صریحاً aktiv و从 localhost */
function otp_display_allowed()
{
    if (!defined('ALLOW_OTP_DISPLAY') || ALLOW_OTP_DISPLAY !== true) return false;
    /* حالت دمو (آزمایشی): نمایش کد روی صفحه مجاز است. در production فقط localhost. */
    if (APP_ENV === 'demo') return true;
    $ip = client_ip();
    return $ip === '127.0.0.1' || $ip === '::1';
}

function is_https()
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string)$_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https')
        || (isset($_SERVER['HTTP_X_FORWARDED_SSL']) && strtolower((string)$_SERVER['HTTP_X_FORWARDED_SSL']) === 'on');
}
function client_ip()
{
    /* در production درخواست از Cloudflare و بعد سرور Node (پروکسی 127.0.0.1) عبور میکند؛
       آی‌پی واقعی کاربر در هدرهای CF-Connecting-IP / X-Forwarded-For است. */
    $candidates = [];
    if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) $candidates[] = (string)$_SERVER['HTTP_CF_CONNECTING_IP'];
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $parts = explode(',', (string)$_SERVER['HTTP_X_FORWARDED_FOR']);
        $candidates[] = trim($parts[0]);
    }
    $candidates[] = (string)($_SERVER['REMOTE_ADDR'] ?? '');
    foreach ($candidates as $c) {
        $c = substr(trim($c), 0, 45);
        if ($c !== '' && filter_var($c, FILTER_VALIDATE_IP)) return $c;
    }
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
}

/* محدودیت نرخ مستقل از events — fail-closed (در خطا دسترسی رد میشود)؛ سازگار با MySQL و SQLite */
function rate_limit($type, $max, $windowSec, $key = '')
{
    try {
        $pdo = db();
        if (defined('DB_SQLITE') && DB_SQLITE !== '') {
            $pdo->exec("CREATE TABLE IF NOT EXISTS rate_limits (k TEXT PRIMARY KEY, hits INT NOT NULL DEFAULT 0, window_start INT NOT NULL)");
        } else {
            $pdo->exec("CREATE TABLE IF NOT EXISTS rate_limits (
                k VARCHAR(160) NOT NULL PRIMARY KEY,
                hits INT UNSIGNED NOT NULL DEFAULT 0,
                window_start INT UNSIGNED NOT NULL,
                INDEX idx_rl_window (window_start)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
        $k = substr($type . '|' . client_ip() . '|' . (string)$key, 0, 160);
        $now = time();
        $st = $pdo->prepare('SELECT hits, window_start FROM rate_limits WHERE k = ?');
        $st->execute([$k]);
        $row = $st->fetch();
        if (!$row) {
            $pdo->prepare('INSERT INTO rate_limits (k, hits, window_start) VALUES (?,1,?)')->execute([$k, $now]);
            return true;
        }
        if (($now - (int)$row['window_start']) >= $windowSec) {
            $pdo->prepare('UPDATE rate_limits SET hits = 1, window_start = ? WHERE k = ?')->execute([$now, $k]);
            return true;
        }
        if ((int)$row['hits'] >= $max) return false;
        $pdo->prepare('UPDATE rate_limits SET hits = hits + 1 WHERE k = ?')->execute([$k]);
        return true;
    } catch (Throwable $e) {
        if (function_exists('error_log')) error_log('rate_limit DB error: ' . $e->getMessage());
        return false; /* fail-closed */
    }
}

function add_event($type, $studentId = null, $meta = '')
{
    try {
        $st = db()->prepare('INSERT INTO events (student_id, type, meta, ip, created_at) VALUES (?,?,?,?,?)');
        $st->execute([$studentId ? (int)$studentId : null, (string)$type, mb_substr((string)$meta, 0, 250), client_ip(), now()]);
    } catch (Throwable $e) {
        // ثبت رخداد نباید جریان اصلی را متوقف کند
    }
}

/* ================================================================== *
 *  گارد امنیتی: بررسی کشور IP قبل از ورود، کپچای داخلی، محدودیت نرخ
 * ------------------------------------------------------------------ *
 *  قوانین:
 *  - آی‌پی خارج از ایران (یا کشور نامشخص) قبل از ورود/ثبت‌نام/کد یکبارمصرف
 *    باید کپچای داخلی را حل کند؛ کاربران داخل ایران از کپچای جغرافیایی معافند.
 *  - سقف درخواست ورود: ۱۰ بار در ۳ دقیقه برای خارج از ایران.
 *    برای داخل ایران سقف ۴ برابر است (هر درخواست معادل ¼ سقف خارجی).
 *  - عبور از سقف => نمایش کپچا؛ حل درست => ادامه، حل نادرست ۳ بار => مسدودی ۴۲۹ به مدت ۸ دقیقه
 *    و ثبت رویداد Abuse برای نمایش در پنل مدیریت (بخش اعلان‌ها).
 *  - حساب مدیر لاگین‌شده کاملاً معاف است و هیچ محدودیتی ندارد.
 * ================================================================== */
if (!defined('GUARD_WINDOW_SEC')) define('GUARD_WINDOW_SEC', 180);          /* ۳ دقیقه */
if (!defined('GUARD_THRESHOLD_FOREIGN')) define('GUARD_THRESHOLD_FOREIGN', 10);
if (!defined('GUARD_THRESHOLD_IRAN')) define('GUARD_THRESHOLD_IRAN', 40);   /* ۴ برابر خارجی = وزن ¼ */
if (!defined('GUARD_BLOCK_SEC')) define('GUARD_BLOCK_SEC', 480);            /* ۸ دقیقه */
if (!defined('GUARD_CAPTCHA_FAIL_BLOCK')) define('GUARD_CAPTCHA_FAIL_BLOCK', 3);
if (!defined('GUARD_CAPTCHA_PASS_TTL')) define('GUARD_CAPTCHA_PASS_TTL', 600);

function guard_tables()
{
    static $done = false;
    if ($done) return;
    $done = true;
    try {
        $pdo = db();
        if (defined('DB_SQLITE') && DB_SQLITE !== '') {
            $pdo->exec("CREATE TABLE IF NOT EXISTS guard_ips (ip TEXT PRIMARY KEY, country TEXT NOT NULL DEFAULT '', hits INT NOT NULL DEFAULT 0, fails INT NOT NULL DEFAULT 0, window_start INT NOT NULL DEFAULT 0, blocked_until INT NOT NULL DEFAULT 0, blocked_reported INT NOT NULL DEFAULT 0, updated_at TEXT NULL)");
            $pdo->exec("CREATE TABLE IF NOT EXISTS abuse_events (id INTEGER PRIMARY KEY AUTOINCREMENT, ip TEXT NOT NULL DEFAULT '', country TEXT NOT NULL DEFAULT '', type TEXT NOT NULL DEFAULT '', student_id INT NULL, detail TEXT NULL, is_read INT NOT NULL DEFAULT 0, created_at TEXT NULL)");
        } else {
            $pdo->exec("CREATE TABLE IF NOT EXISTS guard_ips (ip VARCHAR(45) NOT NULL PRIMARY KEY, country VARCHAR(8) NOT NULL DEFAULT '', hits INT NOT NULL DEFAULT 0, fails INT NOT NULL DEFAULT 0, window_start INT NOT NULL DEFAULT 0, blocked_until INT NOT NULL DEFAULT 0, blocked_reported TINYINT(1) NOT NULL DEFAULT 0, updated_at DATETIME NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            $pdo->exec("CREATE TABLE IF NOT EXISTS abuse_events (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, ip VARCHAR(45) NOT NULL DEFAULT '', country VARCHAR(8) NOT NULL DEFAULT '', type VARCHAR(40) NOT NULL DEFAULT '', student_id BIGINT UNSIGNED NULL, detail VARCHAR(250) NULL, is_read TINYINT(1) NOT NULL DEFAULT 0, created_at DATETIME NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
    } catch (Throwable $e) {
        if (function_exists('error_log')) error_log('guard_tables error: ' . $e->getMessage());
    }
}

/* کشور آی‌پی: اول هدر Cloudflare، بعد شبکه داخلی (=ایران)، بعد کش پایگاه‌داده، بعد ip-api.com */
function guard_ip_country($ip)
{
    $cf = strtoupper(trim((string)($_SERVER['HTTP_CF_IPCOUNTRY'] ?? '')));
    if ($cf === 'T1') return 'T1'; /* تور */
    if (preg_match('/^[A-Z]{2}$/', $cf) && $cf !== 'XX') return $cf;
    if ($ip === '' || filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
        return 'IR'; /* شبکه داخلی/محلی */
    }
    try {
        guard_tables();
        $st = db()->prepare('SELECT country FROM guard_ips WHERE ip = ?');
        $st->execute([$ip]);
        $row = $st->fetch();
        if ($row && (string)$row['country'] !== '') return (string)$row['country'];
    } catch (Throwable $e) { /* ادامه با جستجوی خارجی */ }
    $ctx = stream_context_create(['http' => ['timeout' => 2, 'ignore_errors' => true]]);
    $raw = @file_get_contents('http://ip-api.com/json/' . rawurlencode($ip) . '?fields=status,countryCode', false, $ctx);
    if ($raw) {
        $j = json_decode($raw, true);
        if (isset($j['countryCode']) && preg_match('/^[A-Z]{2}$/', strtoupper((string)$j['countryCode']))) {
            return strtoupper((string)$j['countryCode']);
        }
    }
    return ''; /* نامشخص => مثل خارج از کشور behandelt میشود */
}

function guard_is_exempt()
{
    /* مدیر لاگین‌شده هیچ محدودیتی ندارد */
    if (!empty($_SESSION['admin_id'])) return true;
    /* سشن پنل مدیریت کوکی جدا (MJZ_ADMIN) دارد؛ برای معافیت روی صفحات دانش‌آموزی
       کوکی امضاشده‌ای که هنگام ورود مدیر صادر میشود بررسی میشود. */
    $raw = (string)($_COOKIE['mjz_admin_guard'] ?? '');
    if ($raw === '') return false;
    $parts = explode('.', $raw);
    if (count($parts) !== 3) return false;
    [$aid, $exp, $sig] = $parts;
    if (!ctype_digit($aid) || !ctype_digit($exp) || (int)$exp <= time()) return false;
    $expect = hash_hmac('sha256', $aid . '.' . $exp, APP_KEY);
    if (!hash_equals($expect, $sig)) return false;
    try {
        $st = db()->prepare('SELECT id FROM admins WHERE id = ?');
        $st->execute([(int)$aid]);
        return (bool)$st->fetch();
    } catch (Throwable $e) {
        return false;
    }
}

function guard_set_admin_cookie($adminId)
{
    $exp = time() + 43200; /* ۱۲ ساعت */
    $val = (int)$adminId . '.' . $exp . '.' . hash_hmac('sha256', (int)$adminId . '.' . $exp, APP_KEY);
    if (!headers_sent()) {
        setcookie('mjz_admin_guard', $val, [
            'expires' => $exp, 'path' => '/', 'httponly' => true,
            'samesite' => 'Lax', 'secure' => is_https(),
        ]);
    }
}

function guard_clear_admin_cookie()
{
    if (!headers_sent()) {
        setcookie('mjz_admin_guard', '', [
            'expires' => time() - 42000, 'path' => '/', 'httponly' => true,
            'samesite' => 'Lax', 'secure' => is_https(),
        ]);
    }
}

function guard_threshold($country)
{
    return $country === 'IR' ? (int)GUARD_THRESHOLD_IRAN : (int)GUARD_THRESHOLD_FOREIGN;
}

function guard_row($ip, $country)
{
    guard_tables();
    $pdo = db();
    $st = $pdo->prepare('SELECT * FROM guard_ips WHERE ip = ?');
    $st->execute([$ip]);
    $row = $st->fetch();
    if (!$row) {
        $pdo->prepare('INSERT INTO guard_ips (ip, country, hits, fails, window_start, blocked_until, blocked_reported, updated_at) VALUES (?,?,0,0,?,0,0,?)')
            ->execute([$ip, $country, time(), now()]);
        $st->execute([$ip]);
        $row = $st->fetch();
    } elseif ($country !== '' && (string)$row['country'] === '') {
        $pdo->prepare('UPDATE guard_ips SET country = ? WHERE ip = ?')->execute([$country, $ip]);
        $row['country'] = $country;
    }
    return $row ?: ['ip' => $ip, 'country' => $country, 'hits' => 0, 'fails' => 0, 'window_start' => time(), 'blocked_until' => 0, 'blocked_reported' => 0];
}

function guard_record_hit($ip, $country)
{
    $row = guard_row($ip, $country);
    $now = time();
    if ($now - (int)$row['window_start'] >= (int)GUARD_WINDOW_SEC) {
        $hits = 1; $fails = 0; $ws = $now;
    } else {
        $hits = (int)$row['hits'] + 1; $fails = (int)$row['fails']; $ws = (int)$row['window_start'];
    }
    db()->prepare('UPDATE guard_ips SET hits = ?, fails = ?, window_start = ?, updated_at = ? WHERE ip = ?')
        ->execute([$hits, $fails, $ws, now(), $ip]);
    $row['hits'] = $hits; $row['fails'] = $fails; $row['window_start'] = $ws;
    return $row;
}

function guard_report_abuse($type, $detail, $country = '', $studentId = null)
{
    try {
        guard_tables();
        db()->prepare('INSERT INTO abuse_events (ip, country, type, student_id, detail, is_read, created_at) VALUES (?,?,?,?,?,0,?)')
            ->execute([client_ip(), $country, (string)$type, $studentId ? (int)$studentId : null, mb_substr((string)$detail, 0, 250), now()]);
        add_event('abuse_' . $type, $studentId, mb_substr((string)$detail, 0, 200));
    } catch (Throwable $e) {
        if (function_exists('error_log')) error_log('guard_report_abuse error: ' . $e->getMessage());
    }
}

function guard_block_ip($ip, $country, $reason, $studentId = null)
{
    $row = guard_row($ip, $country);
    $until = time() + (int)GUARD_BLOCK_SEC;
    $reported = (int)$row['blocked_reported'];
    db()->prepare('UPDATE guard_ips SET blocked_until = ?, blocked_reported = 1, updated_at = ? WHERE ip = ?')
        ->execute([$until, now(), $ip]);
    if (!$reported) {
        guard_report_abuse('blocked_429', $reason . ' | مسدودی ' . fa((int)GUARD_BLOCK_SEC / 60) . ' دقیقه', $country, $studentId);
    }
    return $until;
}

function guard_show_429($remainingSec)
{
    $remainingSec = max(1, (int)$remainingSec);
    http_response_code(429);
    header('Retry-After: ' . $remainingSec);
    $mins = fa((int)ceil($remainingSec / 60));
    echo '<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>محدودیت موقت</title></head>'
        . '<body style="font-family:Tahoma,sans-serif;max-width:38rem;margin:12vh auto;padding:1.5rem;line-height:1.9;text-align:center">'
        . '<h1>۴۲۹ | درخواست‌های زیاد</h1>'
        . '<p>به دلیل تعداد زیاد درخواست در مدت کوتاه، دسترسی شما به‌طور موقت محدود شده است.</p>'
        . '<p>لطفاً حدود <b>' . $mins . '</b> دقیقه دیگر تلاش کنید.</p>'
        . '</body></html>';
    exit;
}

function guard_captcha_passed()
{
    return !empty($_SESSION['guard_captcha_until'])
        && (int)$_SESSION['guard_captcha_until'] > time()
        && (($_SESSION['guard_captcha_ip'] ?? '') === client_ip());
}

function guard_set_captcha_passed()
{
    $_SESSION['guard_captcha_until'] = time() + (int)GUARD_CAPTCHA_PASS_TTL;
    $_SESSION['guard_captcha_ip'] = client_ip();
    $ip = client_ip();
    try {
        guard_row($ip, guard_ip_country($ip));
        db()->prepare('UPDATE guard_ips SET hits = 0, fails = 0, window_start = ?, updated_at = ? WHERE ip = ?')
            ->execute([time(), now(), $ip]);
    } catch (Throwable $e) { /* قابل اغماض */ }
}

function guard_new_captcha()
{
    $ops = ['+', '−', '×'];
    $op = $ops[random_int(0, count($ops) - 1)];
    $a = random_int(3, 12);
    $b = random_int(2, 9);
    if ($op === '−' && $b > $a) { $t = $a; $a = $b; $b = $t; }
    if ($op === '+') $ans = $a + $b;
    elseif ($op === '−') $ans = $a - $b;
    else $ans = $a * $b;
    $_SESSION['guard_captcha_answer'] = $ans;
    $_SESSION['guard_captcha_expires'] = time() + 300;
    $_SESSION['guard_question'] = fa($a) . ' ' . $op . ' ' . fa($b);
    return (string)$_SESSION['guard_question'];
}

function guard_captcha_answer_ok($input)
{
    if (empty($_SESSION['guard_captcha_answer']) && !isset($_SESSION['guard_captcha_answer'])) return false;
    if ((int)($_SESSION['guard_captcha_expires'] ?? 0) < time()) return false;
    $s = strtr((string)$input, [
        '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
    ]);
    $s = preg_replace('/[^0-9-]/', '', $s);
    return $s !== '' && (int)$s === (int)$_SESSION['guard_captcha_answer'];
}

function guard_require_captcha($page, $reason)
{
    $_SESSION['guard_return'] = $page;
    $_SESSION['guard_reason'] = $reason;
    flash($reason === 'geo'
        ? 'برای ادامه و ورود، لازم است تأیید امنیتی را کامل کنید.'
        : 'تعداد درخواست‌های شما زیاد شده است؛ برای ادامه تأیید امنیتی را کامل کنید.', 'warning');
    redirect(url('captcha'));
}

/* قبل از هر صفحه احراز هویت صدا زده میشود: مسدودی ۴۲۹، کپچای جغرافیایی، کپچای نرخ */
function guard_check($page)
{
    if (guard_is_exempt()) return;
    guard_tables();
    $ip = client_ip();
    $country = guard_ip_country($ip);
    $row = guard_row($ip, $country);
    $now = time();
    if ((int)$row['blocked_until'] > $now) {
        guard_show_429((int)$row['blocked_until'] - $now);
    }
    if ((int)$row['blocked_until'] !== 0 && (int)$row['blocked_until'] <= $now) {
        db()->prepare('UPDATE guard_ips SET blocked_until = 0, blocked_reported = 0, fails = 0, hits = 0, window_start = ?, updated_at = ? WHERE ip = ?')
            ->execute([$now, now(), $ip]);
        $row = guard_row($ip, $country);
    }
    if (guard_captcha_passed()) return;
    $row = guard_record_hit($ip, $country);
    if ($country !== 'IR') {
        guard_require_captcha($page, 'geo');
    }
    if ((int)$row['hits'] >= guard_threshold($country)) {
        guard_require_captcha($page, 'rate');
    }
}

function device_fingerprint()
{
    $fp = isset($_COOKIE['mjz_fp']) ? preg_replace('/[^a-f0-9]/i', '', (string)$_COOKIE['mjz_fp']) : '';
    if (strlen($fp) < 16) {
        $fp = bin2hex(random_bytes(16));
        $secure = is_https();
        if (!headers_sent()) {
            setcookie('mjz_fp', $fp, [
                'expires'  => time() + 31536000 * 2,
                'path'     => '/',
                'httponly' => true,
                'samesite' => 'Lax',
                'secure'   => $secure,
            ]);
        }
        $_COOKIE['mjz_fp'] = $fp;
    }
    $ua = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 180);
    return hash('sha256', $fp . '|' . $ua);
}

function touch_device_fingerprint($studentId = null)
{
    try {
        $hash = device_fingerprint();
        $ua = mb_substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 250);
        $ip = client_ip();
        $sid = $studentId ? (int)$studentId : null;
        $st = db()->prepare('SELECT id, student_id FROM device_fingerprints WHERE fingerprint_hash = ? LIMIT 1');
        $st->execute([$hash]);
        $row = $st->fetch();
        if ($row) {
            db()->prepare('UPDATE device_fingerprints SET student_id = COALESCE(?, student_id), user_agent = ?, ip = ?, last_seen_at = ? WHERE id = ?')
                ->execute([$sid, $ua, $ip, now(), (int)$row['id']]);
        } else {
            db()->prepare('INSERT INTO device_fingerprints (student_id, fingerprint_hash, user_agent, ip, first_seen_at, last_seen_at) VALUES (?,?,?,?,?,?)')
                ->execute([$sid, $hash, $ua, $ip, now(), now()]);
        }
        return $hash;
    } catch (Throwable $e) {
        return null;
    }
}

function is_admin_test_mode()
{
    return !empty($_SESSION['admin_id']) && (string)setting('admin_test_mode', '0') === '1';
}

function can_show_correct_answers($stageId = null)
{
    if (is_admin_test_mode()) return true;
    return (string)setting('show_correct_answers', '1') === '1';
}

/* حالت meltdown: فقط پنل هنرجو/صفحه اصلی از کار میافتد، پنل مدیریت باقی است */
function meltdown_active()
{
    return (string)setting('meltdown_mode', '0') === '1';
}

function meltdown_page()
{
    if (defined('TEST_MODE')) throw new RuntimeException('MELTDOWN');
    http_response_code(503);
    $title = 'سامانه موقتاً در دسترس نیست';
    echo '<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8">';
    echo '<base href="' . e(base_href()) . '">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . e($title) . ' | ' . e(APP_NAME) . '</title>';
    echo '<link rel="stylesheet" href="assets/style.css"></head><body class="page-error">';
    echo '<div class="error-wrap"><div class="card error-card" role="alert">';
    echo '<div class="error-code">ERR-503</div>';
    echo '<h1>' . e($title) . '</h1>';
    echo '<p class="muted">به دلیل انجامعملیات فنی، سامانه هنرجویان موقتاً در دسترس نیست. لطفاً بعداً مراجعه کنید.</p>';
    echo '</div></div></body></html>';
    exit;
}

function cert_min_percent()
{
    $v = (float)setting('cert_min_percent', '70');
    if ($v < 0) $v = 0;
    if ($v > 100) $v = 100;
    return $v;
}

function total_possible_score()
{
    try {
        $st = db()->query('SELECT COALESCE(SUM(weight),0) AS w FROM stages WHERE is_published = 1');
        $row = $st ? $st->fetch() : null;
        return $row ? (float)$row['w'] : 100.0;
    } catch (Throwable $e) {
        return 100.0;
    }
}

function student_percent_score($studentId)
{
    $sum = student_summary((int)$studentId);
    $total = total_possible_score();
    if ($total <= 0) return 0.0;
    return ($sum['total'] / $total) * 100.0;
}

function student_qualifies_for_certificate($studentId)
{
    return student_percent_score($studentId) >= cert_min_percent();
}

function asset_file_path($url)
{
    $url = trim((string)$url, '/');
    if (strpos($url, '_asset/') === 0) {
        $name = basename($url);
        return PRIVATE_DIR . '/uploads/' . $name;
    }
    if ($url !== '' && strpos($url, 'uploads/') === 0) {
        return __DIR__ . '/' . $url;
    }
    return '';
}

function site_logo_url()
{
    $p = trim((string)setting('cert_logo_path', ''));
    if ($p !== '' && asset_file_path($p) !== '' && file_exists(asset_file_path($p))) return $p;
    return 'assets/img/logo-default.svg';
}

function cert_asset_url($key)
{
    $p = trim((string)setting($key, ''));
    if ($p !== '' && asset_file_path($p) !== '' && file_exists(asset_file_path($p))) return $p;
    return '';
}

/* ------------------------------------------------------------------ *
 *  تاریخ شمسی
 * ------------------------------------------------------------------ */

function g2j($gy, $gm, $gd)
{
    $g_d_m = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
    $gy2 = ($gm > 2) ? ($gy + 1) : $gy;
    $days = 355666 + (365 * $gy) + ((int)(($gy2 + 3) / 4)) - ((int)(($gy2 + 99) / 100))
        + ((int)(($gy2 + 399) / 400)) + $gd + $g_d_m[$gm - 1];
    $jy = -1595 + (33 * ((int)($days / 12053)));
    $days %= 12053;
    $jy += 4 * ((int)($days / 1461));
    $days %= 1461;
    if ($days > 365) {
        $jy += (int)(($days - 1) / 365);
        $days = ($days - 1) % 365;
    }
    if ($days < 186) {
        $jm = 1 + (int)($days / 31);
        $jd = 1 + ($days % 31);
    } else {
        $jm = 7 + (int)(($days - 186) / 30);
        $jd = 1 + (($days - 186) % 30);
    }
    return [$jy, $jm, $jd];
}

function jdate($value, $withTime = false)
{
    $ts = is_numeric($value) ? (int)$value : strtotime((string)$value);
    if (!$ts) return '—';
    $parts = g2j((int)date('Y', $ts), (int)date('n', $ts), (int)date('j', $ts));
    $months = ['فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور', 'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند'];
    $out = fa($parts[2]) . ' ' . $months[$parts[1] - 1] . ' ' . fa($parts[0]);
    if ($withTime) $out .= ' - ' . fa(date('H:i', $ts));
    return $out;
}

function mask_name($name)
{
    $parts = preg_split('/\s+/u', trim((string)$name));
    if (count($parts) < 2) return (string)$name;
    return $parts[0] . ' ' . mb_substr($parts[count($parts) - 1], 0, 1) . '‌.';
}

/* ------------------------------------------------------------------ *
 *  CSRF و پیام‌های یک‌باره
 * ------------------------------------------------------------------ */

function csrf_token()
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}

function csrf_input()
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function require_csrf()
{
    $token = $_POST['csrf'] ?? '';
    if (!$token || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], (string)$token)) {
        show_error(419);
    }
}

function flash($message = null, $type = 'info')
{
    if ($message !== null) {
        $_SESSION['flash'] = ['m' => (string)$message, 't' => (string)$type];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function flash_box()
{
    $f = flash();
    if (!$f) return;
    $map = ['info' => 'info', 'success' => 'success', 'error' => 'error', 'warning' => 'warning'];
    echo '<div class="flash flash-' . ($map[$f['t']] ?? 'info') . '">' . e($f['m']) . '</div>';
}

/* ------------------------------------------------------------------ *
 *  سیستم خطاهای کدگذاریشده (کدها از 400)
 *  پیامها از جدول error_messages خوانده میشوند و در پنل مدیریت قابل ویرایشاند.
 *  جزئیات فنی هرگز به کاربر نمایش داده نمیشود.
 * ------------------------------------------------------------------ */

/** پیشفرضها: در صورتی که دیتابیس دردسترس نباشد یا رکوردی حذف شده باشد */
function error_defaults()
{
    return [
        400 => ['درخواست نامعتبر', 'درخواست شما قابل پردازش نیست. لطفاً صفحه را دوباره بارگذاری کرده و تلاش کنید.'],
        401 => ['نیاز به ورود', 'برای دسترسی به این بخش ابتدا وارد حساب کاربری خود شوید.'],
        403 => ['دسترسی ممنوع', 'شما مجوز دسترسی به این بخش را ندارید.'],
        404 => ['صفحه یافت نشد', 'صفحهای که بهدنبال آن هستید وجود ندارد یا جابهجا شده است.'],
        419 => ['نشست منقضی شد', 'نشست شما منقضی شده است. لطفاً صفحه را دوباره بارگذاری کنید.'],
        422 => ['اطلاعات نامعتبر', 'اطلاعات واردشده قابل قبول نیست. لطفاً موارد را بررسی کرده و دوباره تلاش کنید.'],
        423 => ['دسترسی موقتاً قفل است', 'به دلیل تلاشهای ناموفق، دسترسی موقتاً محدود شده است. لطفاً کمی بعد تلاش کنید.'],
        429 => ['درخواستهای زیاد', 'تعداد درخواستهای شما بیش از حد مجاز است. لطفاً کمی بعد تلاش کنید.'],
        500 => ['خطای داخلی سامانه', 'در حال حاضر مشکلی در سامانه رخ داده است. لطفاً کمی بعد دوباره تلاش کنید.'],
        503 => ['سامانه در دسترس نیست', 'سامانه موقتاً در دسترس نیست. لطفاً لحظاتی بعد تلاش کنید.'],
    ];
}

/** دریافت عنوان و پیام خطا بر اساس کد (بدون جزئیات فنی) */
function error_info($code)
{
    $code = (int)$code;
    $defaults = error_defaults();
    $title = $defaults[$code][0] ?? 'خطا';
    $message = $defaults[$code][1] ?? 'مشکلی پیش آمد. لطفاً دوباره تلاش کنید.';
    try {
        $st = db()->prepare('SELECT title, message, active FROM error_messages WHERE code = ?');
        $st->execute([$code]);
        if ($row = $st->fetch()) {
            if ((int)$row['active'] === 1) {
                $title = $row['title'] !== '' ? $row['title'] : $title;
                $message = $row['message'] !== '' ? $row['message'] : $message;
            }
        }
    } catch (Throwable $e) { /* دیتابیس دردسترس نیست: از پیشفرضใช้ میشود */ }
    return ['title' => $title, 'message' => $message];
}

/** نمایش صفحه خطا با کد (بدون جزئیات) و خروج */
function show_error($code, $admin = false)
{
    $code = (int)$code;
    $info = error_info($code);

    if (defined('TEST_MODE')) throw new RuntimeException('ERROR_' . $code . ': ' . $info['title']);

    $http = ($code >= 400 && $code <= 599) ? $code : 500;
    http_response_code($http);

    if ($admin && function_exists('admin_head')) {
        admin_head($info['title']);
        echo '<div class="card error-card" role="alert">';
        echo '<div class="error-code">ERR-' . e($code) . '</div>';
        echo '<h2>' . e($info['title']) . '</h2>';
        echo '<p class="muted">' . e($info['message']) . '</p>';
        echo '<a class="btn btn-primary" href="' . e(admin_url('dashboard')) . '">بازگشت به میز مدیریت</a>';
        echo '</div>';
        admin_foot();
        exit;
    }

    echo '<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . e($info['title']) . ' | ' . e(APP_NAME) . '</title>';
    echo '<link rel="stylesheet" href="assets/style.css"></head><body class="page-error">';
    echo '<div class="error-wrap"><div class="card error-card" role="alert">';
    echo '<div class="error-code">ERR-' . e($code) . '</div>';
    echo '<h1>' . e($info['title']) . '</h1>';
    echo '<p class="muted">' . e($info['message']) . '</p>';
    echo '<a class="btn btn-primary" href="' . e(url('home')) . '">بازگشت به صفحه اصلی</a>';
    echo '</div></div></body></html>';
    exit;
}

/** خطا بصورت flash پیام (کد + پیام ذخیرهشده) */
function flash_error($code, $type = 'error')
{
    $info = error_info($code);
    flash($info['message'] . ' (کد خطا: ' . $code . ')', $type);
}

/* ------------------------------------------------------------------ *
 *  تنظیمات
 * ------------------------------------------------------------------ */

function settings()
{
    static $s = null;
    if ($s !== null) return $s;
    $s = [];
    try {
        foreach (db()->query('SELECT k, v FROM settings') as $row) $s[$row['k']] = $row['v'];
    } catch (Throwable $e) {
        $s = [];
    }
    return $s;
}

function setting($key, $default = '')
{
    $s = settings();
    return array_key_exists($key, $s) ? $s[$key] : $default;
}

function setting_set($key, $value)
{
    $exists = db()->prepare('SELECT k FROM settings WHERE k = ?');
    $exists->execute([$key]);
    if ($exists->fetch()) {
        db()->prepare('UPDATE settings SET v = ? WHERE k = ?')->execute([(string)$value, $key]);
    } else {
        db()->prepare('INSERT INTO settings (k, v) VALUES (?,?)')->execute([$key, (string)$value]);
    }
}

/* ------------------------------------------------------------------ *
 *  متن‌های گواهی الکترونیکی (قابل ویرایش از پنل مدیریت)
 * ------------------------------------------------------------------ */
function cert_defaults()
{
    return [
        'brand'       => APP_NAME,
        'brand_sub'   => APP_TAGLINE,
        'chip'        => 'گواهی الکترونیکی',
        'kicker'      => 'گواهی شرکت و موفقیت',
        'title'       => 'لوح تقدیر مسابقه ملی',
        'lead'        => 'این گواهی به نام',
        'body'        => 'هنرجوی پایه <b>{grade}</b>، دانش‌آموز <b>{school}</b> از استان <b>{province}</b>، در {stages} مرحله مسابقه ملی حسابداران جوان شرکت کرده و امتیاز کل <b>{score}</b> را کسب کرده است.',
        'stat_score'  => 'امتیاز کل',
        'stat_rank'   => 'رتبه کشوری',
        'stat_date'   => 'تاریخ صدور',
        'code_label'  => 'کد استعلام',
        'seal_top'    => 'گواهی معتبر',
        'seal_bottom' => 'دبیرخانه مسابقه',
        'sign_dept'   => 'دبیرخانه مسابقه',
        'sign_note'   => 'این گواهی به‌صورت الکترونیکی صادر شده است.',
    ];
}

function cert_text($key)
{
    $defaults = cert_defaults();
    return setting('cert_' . $key, $defaults[$key] ?? '');
}

/* ------------------------------------------------------------------ *
 *  احراز هویت
 * ------------------------------------------------------------------ */

function student()
{
    if (empty($_SESSION['student_id'])) return null;
    $st = db()->prepare('SELECT * FROM students WHERE id = ?');
    $st->execute([(int)$_SESSION['student_id']]);
    $row = $st->fetch();
    if (!$row || (int)$row['is_blocked'] === 1
        || (!empty($row['suspend_until']) && strtotime($row['suspend_until']) > time())) {
        unset($_SESSION['student_id']);
        return null;
    }
    if (!empty($row['suspend_until']) && strtotime($row['suspend_until']) <= time()) {
        db()->prepare('UPDATE students SET suspend_until = NULL WHERE id = ?')->execute([(int)$row['id']]);
    }
    return $row;
}

function require_student()
{
    $s = student();
    if (!$s) {
        flash('برای ورود به این بخش ابتدا وارد شوید.', 'info');
        redirect(url('login'));
    }
    return $s;
}

function admin_user()
{
    if (empty($_SESSION['admin_id'])) return null;
    $st = db()->prepare('SELECT * FROM admins WHERE id = ?');
    $st->execute([(int)$_SESSION['admin_id']]);
    return $st->fetch() ?: null;
}

function require_admin()
{
    if (!admin_user()) {
        flash('ابتدا با حساب مدیر وارد شوید.', 'info');
        redirect(admin_url('login'));
    }
}

/* تغییر رمز اجباری برای حسابهایی که هنوز رمز پیشفرض دارند */
function admin_must_change_password($admin = null)
{
    if ($admin === null) $admin = admin_user();
    return $admin && (int)($admin['must_change_password'] ?? 0) === 1;
}

/* ------------------------------------------------------------------ *
 *  داده‌های مسابقه
 * ------------------------------------------------------------------ */

function stages($onlyPublished = true)
{
    $sql = 'SELECT * FROM stages' . ($onlyPublished ? ' WHERE is_published = 1' : '') . ' ORDER BY stage_no ASC';
    return db()->query($sql)->fetchAll();
}

function stage_by_id($id)
{
    $st = db()->prepare('SELECT * FROM stages WHERE id = ?');
    $st->execute([(int)$id]);
    return $st->fetch() ?: null;
}

function provinces()
{
    return [
        'آذربایجان شرقی', 'آذربایجان غربی', 'اردبیل', 'اصفهان', 'البرز', 'ایلام', 'بوشهر', 'تهران',
        'چهارمحال و بختیاری', 'خراسان جنوبی', 'خراسان رضوی', 'خراسان شمالی', 'خوزستان', 'زنجان',
        'سمنان', 'سیستان و بلوچستان', 'فارس', 'قزوین', 'قم', 'کردستان', 'کرمان', 'کرمانشاه',
        'کهگیلویه و بویراحمد', 'گلستان', 'گیلان', 'لرستان', 'مازندران', 'مرکزی', 'هرمزگان', 'همدان', 'یزد',
    ];
}

function attempts_of($studentId)
{
    $st = db()->prepare('SELECT * FROM attempts WHERE student_id = ?');
    $st->execute([(int)$studentId]);
    $out = [];
    foreach ($st->fetchAll() as $row) $out[(int)$row['stage_id']] = $row;
    return $out;
}

function unlocks_of($studentId)
{
    $st = db()->prepare('SELECT * FROM unlocks WHERE student_id = ?');
    $st->execute([(int)$studentId]);
    $out = [];
    foreach ($st->fetchAll() as $row) $out[(int)$row['stage_id']] = $row;
    return $out;
}

function attempt_of($studentId, $stageId)
{
    $st = db()->prepare('SELECT * FROM attempts WHERE student_id = ? AND stage_id = ?');
    $st->execute([(int)$studentId, (int)$stageId]);
    return $st->fetch() ?: null;
}

function previous_stage($stage)
{
    $st = db()->prepare('SELECT * FROM stages WHERE is_published = 1 AND stage_no < ? ORDER BY stage_no DESC LIMIT 1');
    $st->execute([(int)$stage['stage_no']]);
    return $st->fetch() ?: null;
}

function next_stage($stage)
{
    $st = db()->prepare('SELECT * FROM stages WHERE is_published = 1 AND stage_no > ? ORDER BY stage_no ASC LIMIT 1');
    $st->execute([(int)$stage['stage_no']]);
    return $st->fetch() ?: null;
}

function stage_is_unlocked($stage, array $attempts, array $unlocks)
{
    $prev = previous_stage($stage);
    if (!$prev) return true;
    if (empty($attempts[(int)$prev['id']]) || $attempts[(int)$prev['id']]['status'] !== 'submitted') return false;
    return !empty($unlocks[(int)$stage['id']]['solved_at']);
}

function finalize_attempt($attemptId)
{
    $pdo = db();
    $st = $pdo->prepare('SELECT a.*, s.weight, s.time_limit_sec FROM attempts a JOIN stages s ON s.id = a.stage_id WHERE a.id = ?');
    $st->execute([(int)$attemptId]);
    $attempt = $st->fetch();
    if (!$attempt || $attempt['status'] !== 'in_progress') return;

    $q = $pdo->prepare('SELECT ans.id, ans.question_id, ans.selected_option, q.correct_option, q.is_iq, ans.is_challenge
                        FROM answers ans JOIN questions q ON q.id = ans.question_id
                        WHERE ans.attempt_id = ?');
    $q->execute([(int)$attemptId]);
    $rows = $q->fetchAll();

    $total = count($rows);
    $correct = 0;
    $iqCorrect = 0;
    $upd = $pdo->prepare('UPDATE answers SET is_correct = ? WHERE id = ?');
    foreach ($rows as $i => $row) {
        $ok = ($row['selected_option'] !== null && $row['selected_option'] !== ''
            && strtoupper((string)$row['selected_option']) === strtoupper((string)$row['correct_option'])) ? 1 : 0;
        $rows[$i]['is_correct_mark'] = $ok;
        if ($ok) {
            $correct++;
            if ((int)$row['is_iq'] === 1) $iqCorrect++;
        }
        $upd->execute([$ok, (int)$row['id']]);
    }

    $weight = (float)$attempt['weight'];
    // فقط سوالاتی که هنرجو صریحاً بهعنوان چالشی انتخاب کرده (is_challenge) دو برابر امتیاز دارند
    $weighted = 0;
    foreach ($rows as $row) {
        if ((int)($row['is_challenge'] ?? 0) === 1 && (int)$row['is_correct_mark'] === 1) $weighted += 2;
        elseif ((int)$row['is_correct_mark'] === 1) $weighted += 1;
    }
    $weighted = min($total, $weighted); /* حداکثر امتیاز مرحله = وزن آن */
    $score = $total > 0 ? round(($weighted / $total) * $weight, 2) : 0.0;

    $started = strtotime($attempt['started_at']);
    $duration = max(0, min(time() - $started, (int)$attempt['time_limit_sec']));

    $u = $pdo->prepare("UPDATE attempts SET status = 'submitted', submitted_at = ?, duration_sec = ?, score = ?, raw_correct = ?, raw_total = ? WHERE id = ? AND status = 'in_progress'");
    $u->execute([now(), $duration, $score, $correct, $total, (int)$attemptId]);
}

/* شافل امن با random_int (بدون آلوده کردن mt_srand سراسری) */
function secure_shuffle(array &$items)
{
    for ($i = count($items) - 1; $i > 0; $i--) {
        $j = random_int(0, $i);
        if ($i !== $j) { $tmp = $items[$i]; $items[$i] = $items[$j]; $items[$j] = $tmp; }
    }
    return $items;
}
function start_attempt($student, $stage)
{
    $pdo = db();
    $existing = attempt_of($student['id'], $stage['id']);
    if ($existing) return (int)$existing['id'];

    // فیلتر بر اساس پایه تحصیلی هنرجو — بدون fallback به سایر پایهها
    $grade = (int)($student['grade'] ?? 0);
    $st = $pdo->prepare('SELECT id, is_key, is_iq, category FROM questions WHERE stage_id = ? AND is_active = 1 AND grade = ? ORDER BY id ASC');
    $st->execute([(int)$stage['id'], $grade]);
    $all = $st->fetchAll();
    if (!$all) return 0;

    // تعداد سوالات چالشی انتخابشده توسط هنرجو (فقط مراحل ۲ و ۳)
    $challengeCount = 0;
    if ((int)$stage['stage_no'] >= 2) {
        $challengeCount = max(0, min(4, (int)post('challenge_count')));
    }

    $keys = [];
    $rest = [];
    foreach ($all as $row) {
        if ((int)$row['is_key'] === 1) $keys[] = $row; else $rest[] = $row;
    }

    // تعداد دقیق سؤالات کلیدی_from تنظیمات همان مرحله
    $keyCount = max(1, (int)($stage['key_question_count'] ?? 2));
    if (count($keys) < $keyCount) {
        $GLOBALS['start_attempt_error'] = 'برای پایه ' . fa($grade) . ' در مرحله ' . fa($stage['stage_no'])
            . ' تنها ' . fa(count($keys)) . ' سؤال کلیدی موجود است ولی ' . fa($keyCount)
            . ' سؤال لازم است. لطفاً ابتدا سؤالات کلیدی کافی ثبت کنید.';
        return 0;
    }

    // ترجیح سؤالاتی که این هنرجو قبلاً دریافت نکرده است
    $usedIds = [];
    if ($pdo->query("SELECT 1 FROM student_key_history LIMIT 0") !== false) {
        $h = $pdo->prepare('SELECT question_id FROM student_key_history WHERE student_id = ? AND stage_id = ?');
        $h->execute([(int)$student['id'], (int)$stage['id']]);
        foreach ($h->fetchAll() as $row) $usedIds[(int)$row['question_id']] = true;
    }
    $fresh = [];
    foreach ($keys as $k) if (!isset($usedIds[(int)$k['id']])) $fresh[] = $k;
    $pool = count($fresh) >= $keyCount ? $fresh : $keys;

    // انتخاب واقعاً تصادفی و مستقل (بر اساس شناسه سوال، نه شماره ترتیب)
    secure_shuffle($pool);
    $pickedKeys = array_slice($pool, 0, $keyCount);
    secure_shuffle($rest);

    // سهمیه دستهها: از هر دسته تعداد مشخصی سوال (غیرکلیدی) انتخاب شود
    $quota = [];
    $st = $pdo->prepare('SELECT category, question_count FROM stage_category_quota WHERE stage_id = ?');
    $st->execute([(int)$stage['id']]);
    foreach ($st->fetchAll() as $row) {
        $quota[$row['category']] = max(0, (int)$row['question_count']);
    }

    $byCat = [];
    foreach ($rest as $row) {
        $cat = (string)($row['category'] ?? 'عمومی');
        if ($cat === '') $cat = 'عمومی';
        $byCat[$cat][] = $row;
    }

    $limit = max(1, (int)$stage['question_count']);
    $picked = $pickedKeys;
    $need = $limit - count($picked);
    $chosenIds = [];
    foreach ($picked as $p) $chosenIds[(int)$p['id']] = true;

    // سوالات چالشی (IQ) به جای سوالات عادی — امتیاز دو برابر در finalize محاسبه میشود
    $pickedChallenge = [];
    if ($challengeCount > 0) {
        $challenges = [];
        foreach ($rest as $row) if ((int)$row['is_iq'] === 1) $challenges[] = $row;
        // اگر به تعداد کافی چالش وجود نداشت، از سوالات عادی همان مرحله complement میشود
        if (count($challenges) < $challengeCount) {
            foreach ($rest as $row) {
                if ((int)$row['is_iq'] !== 1 && count($challenges) < $challengeCount) $challenges[] = $row;
            }
        }
        shuffle($challenges);
        foreach ($challenges as $row) {
            if (count($pickedChallenge) >= $challengeCount || $need <= 0) break;
            if (isset($chosenIds[(int)$row['id']])) continue;
            $pickedChallenge[] = $row;
            $picked[] = $row;
            $chosenIds[(int)$row['id']] = true;
            $need--;
        }
    }

    if ($need > 0 && !empty($quota)) {
        foreach ($quota as $cat => $cnt) {
            if ($need <= 0) break;
            if ($cnt <= 0 || empty($byCat[$cat])) continue;
            $pool = $byCat[$cat];
            shuffle($pool);
            foreach ($pool as $row) {
                if ($need <= 0) break;
                if (isset($chosenIds[(int)$row['id']])) continue;
                $picked[] = $row;
                $chosenIds[(int)$row['id']] = true;
                $need--;
            }
        }
    }
    if ($need > 0) {
        shuffle($rest);
        foreach ($rest as $row) {
            if ($need <= 0) break;
            if (isset($chosenIds[(int)$row['id']])) continue;
            $picked[] = $row;
            $chosenIds[(int)$row['id']] = true;
            $need--;
        }
    }
    shuffle($picked);

    $started = now();
    $deadline = date('Y-m-d H:i:s', time() + (int)$stage['time_limit_sec']);
    $fp = touch_device_fingerprint((int)$student['id']);

    $pdo->beginTransaction();
    try {
        $hasFp = false;
        try { $pdo->query('SELECT fingerprint_hash FROM attempts LIMIT 0'); $hasFp = true; } catch (Throwable $e) { $hasFp = false; }
        if ($hasFp) {
            $ins = $pdo->prepare("INSERT INTO attempts (student_id, stage_id, started_at, deadline_at, status, fingerprint_hash, challenge_count) VALUES (?,?,?,?,'in_progress',?,?)");
            $ins->execute([(int)$student['id'], (int)$stage['id'], $started, $deadline, $fp, $challengeCount]);
        } else {
            $ins = $pdo->prepare("INSERT INTO attempts (student_id, stage_id, started_at, deadline_at, status, challenge_count) VALUES (?,?,?,?,'in_progress',?)");
            $ins->execute([(int)$student['id'], (int)$stage['id'], $started, $deadline, $challengeCount]);
        }
        $id = (int)$pdo->lastInsertId();

        // سابقه هنرجو (برای جلوگیری از تکرار در آزمونهای بعدی)
        try {
            $hi = $pdo->prepare('INSERT IGNORE INTO student_key_history (student_id, stage_id, question_id, attempt_id, created_at) VALUES (?,?,?,?,?)');
            foreach ($pickedKeys as $k) $hi->execute([(int)$student['id'], (int)$stage['id'], (int)$k['id'], $id, $started]);
        } catch (Throwable $e) { /* جدول سابقه در نصبهای قدیمی ممکن است نباشد */ }

        // ذخیره تخصیص سوالهای کلیدی به این تلاش
        // key_slot بر اساس ترتیب نهایی سوالات در امتحان ($picked) تعیین میشود تا آنچه
        // هنرجو در صفحه مرور به ترتیب میبیند، دقیقاً همان ترتیب ارقام کد باشد.
        $keyIds = [];
        foreach ($pickedKeys as $k) $keyIds[(int)$k['id']] = true;
        if (!empty($keyIds)) {
            $akq = $pdo->prepare("INSERT INTO attempt_key_questions (attempt_id, question_id, key_slot, earned, created_at) VALUES (?,?,?,0,?)");
            $slot = 1;
            foreach ($picked as $row) {
                if (isset($keyIds[(int)$row['id']])) {
                    $akq->execute([$id, (int)$row['id'], $slot++, $started]);
                }
            }
        }

        $a = $pdo->prepare('INSERT INTO answers (attempt_id, question_id, position, is_challenge) VALUES (?,?,?,?)');
        $challengeIds = [];
        foreach ($pickedChallenge as $pc) $challengeIds[(int)$pc['id']] = true;
        $pos = 0;
        foreach ($picked as $row) {
            $a->execute([$id, (int)$row['id'], ++$pos, isset($challengeIds[(int)$row['id']]) ? 1 : 0]);
        }
        $pdo->commit();
        add_event('stage_start', (int)$student['id'], 'stage=' . $stage['stage_no'] . ';keys=' . count($pickedKeys) . ';fp=' . substr((string)$fp, 0, 12));
        return $id;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        // درخواست همزمان: اگر تلاشی توسط درخواست دیگری ساخته شد، همان را برگردان
        $existing = attempt_of($student['id'], $stage['id']);
        if ($existing) return (int)$existing['id'];
        throw $e;
    }
}

function stage_questions($attemptId)
{
    $st = db()->prepare('SELECT q.*, ans.selected_option, ans.position
                         FROM answers ans JOIN questions q ON q.id = ans.question_id
                         WHERE ans.attempt_id = ? ORDER BY ans.position ASC');
    $st->execute([(int)$attemptId]);
    return $st->fetchAll();
}

function remaining_seconds($attempt)
{
    return max(0, (int)(strtotime($attempt['deadline_at']) - time()));
}

/* ------------------------------------------------------------------ *
 *  کلید مرحله (رقم‌های حاصل از پاسخ‌های کلیدی)
 * ------------------------------------------------------------------ */

/* اولین شماره ترتیب آزاد در محدوده (مرحله + پایه) */
function next_free_key_position($stageId, $grade, $excludeId = 0, $preferred = 1)
{
    $pdo = db();
    $pos = max(1, (int)$preferred);
    $guard = 0;
    while ($guard++ < 500) {
        $st = $pdo->prepare('SELECT id FROM questions WHERE stage_id = ? AND grade = ? AND is_key = 1 AND key_position = ? AND id <> ?');
        $st->execute([(int)$stageId, (int)$grade, $pos, (int)$excludeId]);
        if (!$st->fetch()) return $pos;
        $pos++;
    }
    return 0;
}
function key_questions($stageId)
{
    $st = db()->prepare('SELECT id, key_position, key_digit, correct_option FROM questions
                         WHERE stage_id = ? AND is_active = 1 AND is_key = 1
                         ORDER BY id ASC');
    $st->execute([(int)$stageId]);
    return $st->fetchAll();
}

function stage_has_keys($stage)
{
    return count(key_questions($stage['id'])) > 0;
}

function key_offset($student, $stage)
{
    $raw = hash_hmac('sha256', $student['national_code'] . '|' . $stage['id'] . '|' . APP_KEY, APP_KEY);
    return hexdec(substr($raw, 0, 8)) % 10;
}

function key_state($student, $stage)
{
    $attempt = attempt_of($student['id'], $stage['id']);
    if (!$attempt) {
        return ['slots' => [], 'count' => 0, 'missing' => 0, 'complete' => false, 'check' => null, 'code' => null, 'length' => 0];
    }

    $pdo = db();
    $offset = key_offset($student, $stage);

    // پاسخ‌های این تلاش
    $answered = [];
    $st = $pdo->prepare('SELECT ans.question_id, ans.selected_option FROM answers ans WHERE ans.attempt_id = ?');
    $st->execute([(int)$attempt['id']]);
    foreach ($st->fetchAll() as $row) $answered[(int)$row['question_id']] = $row;

    // سوال‌های کلیدی تخصیص‌یافته به این تلاش (آmesser جدید) – اگر خالی باشد، به نسخه قبلی fallback می‌کنیم
    $st = $pdo->prepare('SELECT akq.key_slot, akq.question_id, akq.earned, q.key_digit, q.correct_option
                         FROM attempt_key_questions akq
                         JOIN questions q ON q.id = akq.question_id
                         WHERE akq.attempt_id = ?
                         ORDER BY akq.key_slot ASC');
    $st->execute([(int)$attempt['id']]);
    $assignedKeys = $st->fetchAll();

    $useLegacy = count($assignedKeys) === 0;
    if ($useLegacy) {
        $assignedKeys = [];
        $legacySlot = 0;
        foreach (key_questions($stage['id']) as $k) {
            $legacySlot++;
            $assignedKeys[] = [
                'key_slot'     => $legacySlot,
                'question_id'  => (int)$k['id'],
                'earned'       => 0,
                'key_digit'    => (int)$k['key_digit'],
                'correct_option' => $k['correct_option'],
            ];
        }
    }

    // ارقام خریداریشده (کلیدساز) — با position = key_slot ذخیره میشوند
    $revealed = [];
    $st = $pdo->prepare('SELECT key_position FROM key_reveals WHERE student_id = ? AND source_stage_id = ?');
    $st->execute([(int)$student['id'], (int)$stage['id']]);
    foreach ($st->fetchAll() as $row) $revealed[(int)$row['key_position']] = true;

    $slots = [];
    $missing = 0;
    $checkSum = 0;
    foreach ($assignedKeys as $key) {
        $pos = (int)$key['key_slot'];
        $qid = (int)$key['question_id'];
        $ans = $answered[$qid] ?? null;
        $earned = (int)$key['earned'] === 1
            || (isset($ans['selected_option']) && $ans['selected_option'] !== null && $ans['selected_option'] !== ''
                && strtoupper((string)$ans['selected_option']) === strtoupper((string)$key['correct_option']));

        // به‌روزرسانی وضعیت earned در جدول (فقط در نسخه جدید)
        if ($earned && !$useLegacy && (int)$key['earned'] !== 1) {
            $pdo->prepare('UPDATE attempt_key_questions SET earned = 1 WHERE attempt_id = ? AND question_id = ?')
                ->execute([(int)$attempt['id'], $qid]);
        }

        $isRevealed = isset($revealed[$pos]);
        $known = $earned || $isRevealed;
        if (!$known) $missing++;
        $realDigit = ((int)$key['key_digit'] + $offset) % 10;
        if ($known) $checkSum += $realDigit;
        $slots[] = [
            'index'       => $pos,
            'position'    => $pos,
            'question_id' => $qid,
            'earned'      => $earned,
            'digit'       => $known ? $realDigit : null,
            'revealed'    => $isRevealed && !$earned,
        ];
    }

    $complete = count($slots) > 0 && $missing === 0;
    $check = count($slots) > 0 && (int)$stage['check_digit'] === 1 ? $checkSum % 10 : null;
    $code = null;
    if ($complete) {
        // رقم کنترل در ابتدا (چپ‌ترین)، سپس ارقام casas از چپ به راست (ریاضی)
        $code = ($check !== null ? (string)$check : '');
        foreach ($slots as $slot) $code .= (string)$slot['digit'];
    }

    return [
        'slots'    => $slots,
        'count'    => count($slots),
        'missing'  => $missing,
        'complete' => $complete,
        'check'    => $check,
        'code'     => $code,
        'length'   => count($slots) + ((int)$stage['check_digit'] === 1 && count($slots) > 0 ? 1 : 0),
        'attempt_id' => (int)$attempt['id'],
    ];
}

function unlock_row($studentId, $stageId)
{
    $st = db()->prepare('SELECT * FROM unlocks WHERE student_id = ? AND stage_id = ?');
    $st->execute([(int)$studentId, (int)$stageId]);
    return $st->fetch() ?: null;
}

function unlock_touch($studentId, $stageId, array $data)
{
    $row = unlock_row($studentId, $stageId);
    if (!$row) {
        db()->prepare('INSERT INTO unlocks (student_id, stage_id, tries, locked_until, solved_at) VALUES (?,?,0,NULL,NULL)')
            ->execute([(int)$studentId, (int)$stageId]);
        $row = unlock_row($studentId, $stageId);
    }
    $sets = [];
    $args = [];
    foreach ($data as $k => $v) {
        if (!in_array($k, ['tries', 'locked_until', 'solved_at'], true)) continue;
        $sets[] = $k . ' = ?';
        $args[] = $v;
    }
    if (!$sets) return;
    $args[] = (int)$row['id'];
    db()->prepare('UPDATE unlocks SET ' . implode(', ', $sets) . ' WHERE id = ?')->execute($args);
}

/* ------------------------------------------------------------------ *
 *  امتیاز و رتبه‌بندی
 * ------------------------------------------------------------------ */

function penalty_of($studentId)
{
    $st = db()->prepare('SELECT COALESCE(SUM(points),0) AS p FROM key_reveals WHERE student_id = ?');
    $st->execute([(int)$studentId]);
    return (float)$st->fetch()['p'];
}

function penalties_map()
{
    $out = [];
    foreach (db()->query('SELECT student_id, SUM(points) AS p FROM key_reveals GROUP BY student_id') as $row) {
        $out[(int)$row['student_id']] = (float)$row['p'];
    }
    return $out;
}

function standings(array $filter = [], $limit = 100)
{
    $where = ["a.status = 'submitted'", 's.is_blocked = 0'];
    $args = [];
    if (!empty($filter['stage_id'])) {
        $where[] = 'a.stage_id = ?';
        $args[] = (int)$filter['stage_id'];
    }
    if (!empty($filter['grade'])) {
        $where[] = 's.grade = ?';
        $args[] = (int)$filter['grade'];
    }
    if (!empty($filter['province'])) {
        $where[] = 's.province = ?';
        $args[] = (string)$filter['province'];
    }

    $sql = 'SELECT a.student_id, a.score, a.duration_sec, a.submitted_at,
                   s.full_name, s.province, s.grade, s.school_name
            FROM attempts a JOIN students s ON s.id = a.student_id
            WHERE ' . implode(' AND ', $where) . '
            ORDER BY a.submitted_at ASC';
    $st = db()->prepare($sql);
    $st->execute($args);

    $pen = penalties_map();
    $agg = [];
    foreach ($st->fetchAll() as $row) {
        $id = (int)$row['student_id'];
        if (!isset($agg[$id])) {
            $agg[$id] = [
                'id'       => $id,
                'name'     => $row['full_name'],
                'province' => $row['province'],
                'grade'    => (int)$row['grade'],
                'school'   => $row['school_name'],
                'total'    => 0.0,
                'secs'     => 0,
                'stages'   => 0,
                'last'     => (string)$row['submitted_at'],
            ];
        }
        $agg[$id]['total'] += (float)$row['score'];
        $agg[$id]['secs'] += (int)$row['duration_sec'];
        $agg[$id]['stages']++;
        if (strcmp((string)$row['submitted_at'], $agg[$id]['last']) > 0) $agg[$id]['last'] = (string)$row['submitted_at'];
    }

    $list = [];
    foreach ($agg as $id => $row) {
        $row['penalty'] = $pen[$id] ?? 0.0;
        $row['total'] = max(0.0, round($row['total'] - $row['penalty'], 2));
        $list[] = $row;
    }

    usort($list, function ($x, $y) {
        $d = round($y['total'] - $x['total'], 2);
        if ($d != 0) return $d < 0 ? -1 : 1;
        if ($x['secs'] !== $y['secs']) return $x['secs'] <=> $y['secs'];
        return strcmp($x['last'], $y['last']);
    });

    $rank = 0;
    foreach ($list as &$row) $row['rank'] = ++$rank;
    unset($row);

    if ($limit > 0) return array_slice($list, 0, $limit);
    return $list;
}

function student_summary($studentId)
{
    $st = db()->prepare('SELECT COALESCE(SUM(score),0) AS s, COALESCE(SUM(duration_sec),0) AS d, COUNT(*) AS c
                         FROM attempts WHERE student_id = ? AND status = \'submitted\'');
    $st->execute([(int)$studentId]);
    $row = $st->fetch();
    $penalty = penalty_of($studentId);
    return [
        'raw'     => (float)$row['s'],
        'penalty' => $penalty,
        'total'   => max(0.0, round((float)$row['s'] - $penalty, 2)),
        'secs'    => (int)$row['d'],
        'stages'  => (int)$row['c'],
    ];
}

function student_rank($studentId, array $filter = [])
{
    $list = standings($filter, 0);
    foreach ($list as $row) {
        if ((int)$row['id'] === (int)$studentId) return $row['rank'];
    }
    return null;
}

function certificate_code($student)
{
    $sig = strtoupper(substr(hash_hmac('sha256', $student['id'] . '|' . $student['national_code'] . '|' . APP_KEY, APP_KEY), 0, 8));
    return 'MJZ-' . str_pad((string)$student['id'], 4, '0', STR_PAD_LEFT) . '-' . $sig;
}

function certificate_check($code)
{
    if (!preg_match('/^MJZ-(\d{4,8})-([A-F0-9]{8})$/', (string)$code, $m)) return null;
    $id = (int)$m[1];
    $st = db()->prepare('SELECT * FROM students WHERE id = ?');
    $st->execute([$id]);
    $s = $st->fetch();
    if (!$s) return null;
    if (!hash_equals(certificate_code($s), (string)$code)) return null;
    /* فقط گواهیهای صادرشده و ابطالنشده معتبراند */
    $st = db()->prepare('SELECT revoked_at FROM issued_certificates WHERE student_id = ? AND code = ?');
    $st->execute([$id, $code]);
    $row = $st->fetch();
    if (!$row || !empty($row['revoked_at'])) return null;
    return $s;
}

/* ------------------------------------------------------------------ *
 *  پیامک
 * ------------------------------------------------------------------ */

function sms_send($mobile, $text)
{
    if (SMS_PROVIDER !== 'kavenegar' || SMS_API_KEY === '' || !function_exists('curl_init')) return false;
    $url = 'https://api.kavenegar.com/v1/' . rawurlencode(SMS_API_KEY) . '/sms/send.json';
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => http_build_query([
            'receptor' => $mobile,
            'sender'   => SMS_SENDER,
            'message'  => $text,
        ]),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 12,
    ]);
    $result = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    add_event('sms', null, $status . ' ' . mb_substr((string)$result, 0, 120));
    return $status === 200;
}

/* ------------------------------------------------------------------ *
 *  ایمیل (Brvo) و تحویل کد OTP
 * ------------------------------------------------------------------ */

/** ارسال کد OTP از طریق پیامک و/یا ایمیل هنرجو */
function otp_deliver($studentId, $mobile, $code, $purpose = 'login')
{
    $text = APP_NAME . "\nکد تأیید شما: " . $code . "\nاعتبار: " . fa(OTP_TTL_MINUTES) . ' دقیقه';
    $ok = false;
    if (APP_ENV !== 'demo') {
        $ok = sms_send((string)$mobile, $text);
    }
    return $ok;
}

/* ------------------------------------------------------------------ *
 *  قالب صفحه
 * ------------------------------------------------------------------ */

function layout_head($title, $active = '', $bodyClass = '')
{
    touch_device_fingerprint(isset($_SESSION['student_id']) ? (int)$_SESSION['student_id'] : null);
    $s = student();
    $logo = site_logo_url();
    echo '<!doctype html><html lang="fa" dir="rtl" data-auth="' . ($s ? 'user' : 'guest') . '"><head><meta charset="utf-8">';
    echo '<base href="' . e(base_href()) . '">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover, interactive-widget=resizes-content">';
    echo '<meta name="theme-color" media="(prefers-color-scheme: light)" content="#ffffff">';
    echo '<meta name="theme-color" media="(prefers-color-scheme: dark)" content="#23303f">';
    echo '<meta name="color-scheme" content="light dark">';
    echo '<title>' . e($title) . ' | ' . e(APP_NAME) . '</title>';
    echo '<meta name="description" content="' . e(APP_TAGLINE) . '">';
    echo '<script src="assets/theme-init.js?v=57"></script>';
    echo '<link rel="preload" href="assets/fonts/Parastoo-Regular.ttf" as="font" type="font/ttf" crossorigin>';
    echo '<link rel="preload" href="assets/fonts/Vazirmatn-Regular.ttf" as="font" type="font/ttf" crossorigin>';
    echo '<link rel="preload" href="assets/fonts/Vazir-Code-FD.ttf" as="font" type="font/ttf" crossorigin>';
    echo '<link rel="stylesheet" href="assets/style.css?v=58">';
    echo '<link rel="stylesheet" href="assets/theme.css?v=57">';
    echo '<link rel="stylesheet" href="assets/enhanced-v2.css?v=60">';
    echo '<link rel="stylesheet" href="assets/mobile-ios.css?v=4" media="(max-width: 760px)"></head>';
    echo '<body class="' . e($bodyClass) . '">';
    echo '<noscript><style>#app-loader{display:none!important}</style></noscript>';
    echo '<div id="app-loader" aria-hidden="true"><div class="loader-box"><span class="loader-mark">مسابقه ملی حسابداران جوان</span><span class="spinner">' . str_repeat('<i class="spinner-blade"></i>', 12) . '</span><span class="loader-text">در حال بارگذاری…</span></div></div>';
    echo '<header class="site-head"><div class="container head-inner">';
    echo '<div class="head-brand-group">';
    echo '<button class="nav-toggle" type="button" aria-label="باز کردن منو" aria-controls="site-nav" aria-expanded="false" data-nav-toggle><span class="hamburger" aria-hidden="true"><i></i><i></i><i></i></span></button>';
    echo '<a class="brand" href="' . e(url('home')) . '"><span class="brand-mark"><img src="' . e($logo) . '" alt="" class="brand-logo"></span><span class="brand-text"><b>' . e(APP_NAME) . '</b><small>' . e(APP_TAGLINE) . '</small></span></a>';
    echo '</div>';
    echo '<nav id="site-nav" class="site-nav" data-nav aria-label="منوی اصلی">';
    echo '<button class="nav-close" type="button" aria-label="بستن منو" data-nav-close><span aria-hidden="true">×</span></button>';
    $links = [
        'home'        => ['خانه', url('home')],
        'dashboard'   => ['میز کار', url('dashboard')],
        'leaderboard' => ['رتبه‌بندی', url('leaderboard')],
        'rules'       => ['راهنما', url('rules')],    ];
    foreach ($links as $key => $item) {
        echo '<a class="nav-item' . ($active === $key ? ' is-active' : '') . '" href="' . e($item[1]) . '">' . e($item[0]) . '</a>';
    }
    echo '</nav><div class="head-actions">';
    if ($s) {
        $display = trim(($s['first_name'] ?? '') . ' ' . ($s['last_name'] ?? ''));
        if ($display === '') $display = $s['full_name'];
        $initials = mb_substr(($s['first_name'] ?? '') !== '' ? $s['first_name'] : $s['full_name'], 0, 1);
        if (($s['last_name'] ?? '') !== '') $initials .= mb_substr($s['last_name'], 0, 1);
        echo '<div class="user-menu" data-user-menu>';
        echo '<button class="user-menu-btn" type="button" data-user-menu-btn aria-haspopup="true" aria-expanded="false">';
        echo '<span class="avatar">' . e($initials) . '</span>';
        echo '<span class="user-menu-name">' . e($display) . '</span>';
        echo '<span class="user-menu-caret" aria-hidden="true"></span>';
        echo '</button>';
        echo '<div class="user-menu-pop" role="menu">';
        echo '<div class="user-menu-head"><b>' . e($display) . '</b><small>کد ملی ' . fa($s['national_code']) . '</small></div>';
        echo '<a role="menuitem" href="' . e(url('profile')) . '">پروفایل من</a>';
        echo '<a role="menuitem" href="' . e(url('result')) . '">کارنامه من</a>';
        echo '<a role="menuitem" href="' . e(url('certificate')) . '">گواهی من</a>';
        echo '<div class="user-menu-sep" role="separator"></div>';
        echo '<button class="user-menu-item theme-toggle" type="button" role="menuitem" data-theme-menu>تم: خودکار</button>';
        echo '<form method="post" action="' . e(url('logout')) . '" class="user-menu-logout">' . csrf_input() . '<button type="submit" role="menuitem">خروج از حساب</button></form>';
        echo '</div></div>';
    } else {
        echo '<a class="btn btn-sm btn-ghost" href="' . e(url('login')) . '">ورود</a><a class="btn btn-sm btn-primary" href="' . e(url('register')) . '">ثبت‌نام</a>';
    }
    echo '</div></div></header><div class="nav-backdrop" data-nav-backdrop hidden></div><div class="edge-blur" aria-hidden="true"><div></div><div></div><div></div><div></div><div></div><div></div></div><main class="page" id="main-content"><div class="container">';
    if (is_admin_test_mode()) {
        echo '<div class="flash flash-warning">حالت آزمون مدیر روشن است: این بازدید برای تست ثبت می‌شود و برخی محدودیت‌ها برای بررسی برداشته شده‌اند.</div>';
    }
    flash_box();
}

function layout_foot($withScripts = true)
{
    echo '</div></main>';
    echo '<footer class="site-foot"><div class="container foot-grid"><div class="foot-brand"><img src="' . e(site_logo_url()) . '" alt="" class="foot-logo"><div><b>' . e(APP_NAME) . '</b><span>' . e(APP_TAGLINE) . '</span></div></div>';
    echo '<div class="foot-links"><a href="' . e(url('home')) . '">خانه</a><a href="' . e(url('rules')) . '">راهنما</a><a href="' . e(url('leaderboard')) . '">رتبه‌بندی</a><a href="' . e(url('verify')) . '">استعلام گواهی</a></div>';
    echo '<div class="foot-note">دبیرخانه مسابقه ملی حسابداران جوان</div></div></footer>';
    if ($withScripts) {
        echo '<script src="assets/vendor/gsap.min.js?v=57"></script>';
        echo '<script src="assets/vendor/ScrollTrigger.min.js?v=57"></script>';
        echo '<script src="assets/vendor/three.min.js?v=57"></script>';
        echo '<script src="assets/vendor/vanta.waves.min.js?v=57"></script>';
        echo '<script src="assets/app.js?v=57"></script>';
    }
    echo '</body></html>';
}

function admin_head($title, $active = '')
{
    touch_device_fingerprint(null);
    $a = admin_user();
    $logo = site_logo_url();
    $test = (string)setting('admin_test_mode', '0') === '1';
    echo '<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8">';
    echo '<base href="' . e(base_href()) . '">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . e($title) . ' | پنل مدیریت</title>';
    echo '<link rel="stylesheet" href="assets/style.css?v=58">';
    echo '<link rel="stylesheet" href="assets/theme.css?v=57">';
    echo '<link rel="stylesheet" href="assets/enhanced-v2.css?v=60">';
    echo '<link rel="stylesheet" href="assets/mobile-ios.css?v=4" media="(max-width: 760px)"></head><body class="admin-body">';
    echo '<div class="admin-shell"><aside class="admin-side"><a class="brand admin-brand" href="' . e(admin_url('dashboard')) . '"><span class="brand-mark"><img src="' . e($logo) . '" alt="" class="brand-logo"></span><span class="brand-text"><b>میز مدیریت</b><small>' . e(APP_NAME) . '</small></span></a>';
    echo '<nav class="admin-nav">';
    $links = [
        'dashboard'    => 'پیشخوان',
        'stages'       => 'مراحل',
        'questions'    => 'بانک سؤال',
        'participants' => 'شرکت‌کنندگان',
        'certificate'  => 'گواهی و برند',
        'settings'     => 'تنظیمات',
        'quotas'       => 'سهمیه دستهها',
        'errors'       => 'مدیریت خطاها',
        'notifications' => 'اعلان‌ها',
        'password'     => 'امنیت',
    ];
    $abuseUnread = 0;
    try {
        guard_tables();
        $abuseUnread = (int)db()->query('SELECT COUNT(*) FROM abuse_events WHERE is_read = 0')->fetchColumn();
    } catch (Throwable $e) { $abuseUnread = 0; }
    foreach ($links as $key => $label) {
        $badge = ($key === 'notifications' && $abuseUnread > 0)
            ? ' <span class="abnav-badge">' . fa($abuseUnread) . '</span>' : '';
        echo '<a class="anav' . ($active === $key ? ' is-active' : '') . '" href="' . e(admin_url($key)) . '">' . e($label) . $badge . '</a>';
    }
    echo '</nav><div class="admin-side-foot"><a class="btn btn-sm btn-ghost btn-block" href="' . e(url('home')) . '" target="_blank">نمایش سایت</a>';
    if ($a) echo '<div class="admin-user"><span>' . e($a['username']) . '</span><form method="post" action="' . e(admin_url('logout')) . '" style="display:inline">' . csrf_input() . '<button class="link-button" type="submit">خروج</button></form></div>';
    echo '</div></aside><div class="admin-main"><header class="admin-headbar"><div class="admin-head-title"><span class="eyebrow">سامانه مدیریت</span><h1>' . e($title) . '</h1></div>';
    echo '<div class="admin-head-actions"><span class="badge ' . ($test ? 'badge-warning' : '') . '">حالت تست: ' . ($test ? 'فعال' : 'غیرفعال') . '</span></div></header><main class="admin-content">';
    flash_box();
}

function admin_foot()
{
    echo '</main><footer class="admin-foot"><span>' . e(APP_NAME) . '</span><span>میز مدیریت</span></footer></div></div>';
    echo '<script src="assets/vendor/gsap.min.js?v=57"></script>';
    echo '<script src="assets/vendor/ScrollTrigger.min.js?v=57"></script>';
    echo '<script src="assets/app.js?v=57"></script></body></html>';
}

function fatal_page($code)
{
    // پارامتر قدیمی (عنوان/پیام) دیگر به کاربر نمایش داده نمیشود؛ فقط کد خطا اهمیت دارد
    show_error(is_numeric($code) ? (int)$code : 500);
}
