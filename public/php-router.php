<?php
/* Router for PHP's built-in server: emulates the app's .htaccess rules. */
$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$root = __DIR__;

// Blocked areas (same intent as .htaccess)
if (preg_match('#^/(_private|downloads|tools)(/|$)#', $uri)) { http_response_code(403); echo 'Forbidden'; return true; }
if (preg_match('#^/uploads/.*\.php$#i', $uri)) { http_response_code(403); echo 'Forbidden'; return true; }
if (preg_match('#(^|/)\.#', $uri) || strpos($uri, '..') !== false) { http_response_code(403); echo 'Forbidden'; return true; }
if (preg_match('#\.(sql|md|zip|bak|old|log|ini|phar|inc|swp|txt|orig|save|rej)$#i', $uri)) { http_response_code(403); echo 'Forbidden'; return true; }
if (preg_match('#^/admin\.php#i', $uri) || preg_match('#^/php-router\.php#i', $uri)) { http_response_code(403); echo 'Forbidden'; return true; }

$file = $root . urldecode($uri);
if ($uri !== '/' && is_file($file)) {
    if (preg_match('#\.php$#i', $uri)) { http_response_code(403); echo 'Forbidden'; return true; }
    return false; // serve static asset
}

// Admin panel rewrite
if (preg_match('#^/www-admin-non-otp-log(/.*)?$#', $uri)) {
    require $root . '/admin.php';
    return true;
}

// Front controller
require $root . '/index.php';
return true;
