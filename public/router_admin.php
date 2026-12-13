<?php
require_once __DIR__ . '/lib.php';
require_once __DIR__ . '/pages_admin.php';

function handle_admin_request()
{
    /* فقط مسیر مخفی تعریفشده میتواند وارد پنل شود؛ admin.php مستقیم مسدود است */
    $uri = (string)parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
    if (strpos($uri, admin_base_path()) !== 0) {
        http_response_code(404);
        exit;
    }    $page = route_page(true);
    if ($page === '') $page = 'dashboard';

    $routes = [
        'login'              => 'page_admin_login',
        'logout'             => 'page_admin_logout',
        'dashboard'          => 'page_admin_dashboard',
        'stages'             => 'page_admin_stages',
        'questions'          => 'page_admin_questions',
        'question'           => 'page_admin_question',
        'question_toggle'    => 'page_admin_question_toggle',
        'question_delete'    => 'page_admin_question_delete',
        'participants'       => 'page_admin_participants',
        'participant'        => 'page_admin_participant',
        'participant_action' => 'page_admin_participant_action',
        'export'             => 'page_admin_export',
        'certificate'        => 'page_admin_certificate',
        'settings'           => 'page_admin_settings',
        'password'           => 'page_admin_password',
        'errors'             => 'page_admin_errors',
        'quotas'             => 'page_admin_quotas',
        'notifications'      => 'page_admin_notifications',
    ];

    try {
        db();
    } catch (Throwable $ex) {
        if (function_exists('error_log')) error_log('ERR-503 ADMIN DB: ' . $ex->getMessage());
        fatal_page(503);
    }

    if (!isset($routes[$page])) {
        show_error(404, true);
    }

    if (!in_array($page, ['login', 'logout'], true)) {
        require_admin();
        // امنیت: تا زمانی که رمز پیشفرض تغییر نکرده، فقط صفحه تغییر رمز قابل دسترسی است
        if (admin_must_change_password() && !in_array($page, ['password'], true)) {
            flash('برای امنیت سامانه، ابتدا رمز پیشفرض خود را تغییر دهید.', 'warning');
            redirect(admin_url('password'));
        }
    }
    $routes[$page]();
}
