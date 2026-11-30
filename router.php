<?php
/**
 * Only for local testing with PHP's built-in server (it ignores .htaccess):
 *   php -S 127.0.0.1:8000 router.php
 * Mirrors the .htaccess rules: /rezervace -> rezervace.php, /page.php -> 301 /page.
 * Not used on the real web server.
 */
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$qs = isset($_SERVER['QUERY_STRING']) && $_SERVER['QUERY_STRING'] !== '' ? '?' . $_SERVER['QUERY_STRING'] : '';

if (preg_match('~^/(data|inc)(/|$)|^/(config|router)\.php$|\.sqlite~', $path)) {
    http_response_code(404);
    return true;
}
if ($_SERVER['REQUEST_METHOD'] === 'GET' && preg_match('~^/admin/(index|[a-z0-9-]+)\.php$~', $path, $m)) {
    header('Location: /admin/' . ($m[1] === 'index' ? '' : $m[1]) . $qs, true, 301);
    return true;
}
if (preg_match('~^/admin/([a-z0-9-]+)$~', $path, $m) && is_file(__DIR__ . "/admin/{$m[1]}.php")) {
    $_SERVER['SCRIPT_NAME'] = "/admin/{$m[1]}.php";
    $_SERVER['SCRIPT_FILENAME'] = __DIR__ . "/admin/{$m[1]}.php";
    chdir(__DIR__ . '/admin');
    require __DIR__ . "/admin/{$m[1]}.php";
    return true;
}
if ($_SERVER['REQUEST_METHOD'] === 'GET' && preg_match('~^/(index|[a-z0-9-]+)\.php$~', $path, $m)) {
    header('Location: /' . ($m[1] === 'index' ? '' : $m[1]) . $qs, true, 301);
    return true;
}
if (preg_match('~^/([a-z0-9-]+)$~', $path, $m) && is_file(__DIR__ . "/{$m[1]}.php")) {
    $_SERVER['SCRIPT_NAME'] = "/{$m[1]}.php";
    $_SERVER['SCRIPT_FILENAME'] = __DIR__ . "/{$m[1]}.php";
    chdir(__DIR__);
    require __DIR__ . "/{$m[1]}.php";
    return true;
}
return false; // static files, /, /admin/… handled normally
