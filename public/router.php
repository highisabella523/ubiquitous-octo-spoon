<?php
require_once __DIR__ . '/lib.php';
require_once __DIR__ . '/pages_public.php';
require_once __DIR__ . '/pages_student.php';

function handle_request()
{
    /* سرو ایمن تصاویر آپلودشده */
    $uri = (string)parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
    if (strpos($uri, '/_asset/') === 0) {
        $name = basename($uri);
        $path = PRIVATE_DIR . '/uploads/' . $name;
        if (is_file($path) && preg_match('/\.(png|jpg|jpeg|webp)$/i', $name)) {
            $mime = function_exists('finfo_open') ? finfo_file(finfo_open(FILEINFO_MIME_TYPE), $path) : 'image/png';
            header('Content-Type: ' . ($mime ?: 'image/png'));
            header('X-Content-Type-Options: nosniff');
            readfile($path);
            exit;
        }
        show_error(404);
    }

    $page = route_page(false);
    if ($page === '') $page = 'home';

    $routes = [
        'home'          => 'page_home',
        'rules'         => 'page_rules',
        'register'      => 'page_register',
        'login'         => 'page_login',
        'otp'           => 'page_otp',
        'captcha'       => 'page_captcha',
        'logout'        => 'page_logout',
        'leaderboard'   => 'page_leaderboard',
        'verify'        => 'page_verify',
        'dashboard'     => 'page_dashboard',
        'profile'       => 'page_profile',
        'challenge'     => 'page_challenge',
        'start'         => 'page_start',
        'exam'          => 'page_exam',
        'save_answer'   => 'page_save_answer',
        'submit_stage'  => 'page_submit_stage',
        'key'           => 'page_key',
        'reveal'        => 'page_reveal',
        'unlock'        => 'page_unlock',
        'review'        => 'page_review',
        'result'        => 'page_result',
        'certificate'   => 'page_certificate',
        'event'         => 'page_event',
    ];

    try {
        db();
    } catch (Throwable $ex) {
        if (function_exists('error_log')) error_log('ERR-503 DB: ' . $ex->getMessage());
        fatal_page(503);
    }

    if (meltdown_active()) meltdown_page();

    if (!isset($routes[$page])) {
        page_not_found();
        return;
    }
    $routes[$page]();
}
