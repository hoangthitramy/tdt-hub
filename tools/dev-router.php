<?php
/**
 * Router cho máy chủ PHP tích hợp khi chạy ở máy (thay cho .htaccess của Apache).
 *
 *   php -S localhost:8000 -t . tools/dev-router.php
 */
$root = dirname(__DIR__);
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

// Giống .htaccess: chặn truy cập trực tiếp mã nguồn và tệp tải lên
if (preg_match('#^/(app|storage|tools)(/|$)#', $path) || preg_match('#^/media/.*\.(php\d?|phtml|phar|htaccess)$#i', $path)) {
    http_response_code(403);
    echo 'Forbidden';
    return true;
}

// Tệp tĩnh có thật thì để máy chủ trả về
if ($path !== '/' && is_file($root . $path)) return false;

$_SERVER['SCRIPT_NAME'] = '/index.php';
chdir($root);
require $root . '/index.php';
