<?php
/**
 * Cổng cộng đồng & học tập – Trường THPT Tống Duy Tân
 * Bộ điều hướng chính: mọi yêu cầu (trừ tệp tĩnh trong /public) đều đi qua đây.
 */
declare(strict_types=1);

if (PHP_VERSION_ID < 80100) { http_response_code(500); exit('Cần PHP 8.1 trở lên. Hãy đổi phiên bản PHP trong bảng điều khiển hosting.'); }

require __DIR__ . '/app/core.php';

ini_set('display_errors', '0');
error_reporting(E_ALL);

$ROUTES = [];
function route(string $method, string $pattern, callable $fn): void {
    global $ROUTES;
    $keys = [];
    $rx = preg_replace_callback('#/:(\w+)#', function ($m) use (&$keys) { $keys[] = $m[1]; return '/([^/]+)'; }, $pattern);
    $ROUTES[] = [$method, '#^' . $rx . '$#u', $keys, $fn];
}
function get(string $p, callable $fn): void { route('GET', $p, $fn); }
function post(string $p, callable $fn): void { route('POST', $p, $fn); }

// ----------------------------------------------------------------- Tiêu đề bảo mật
header("Content-Security-Policy: default-src 'self'; img-src 'self' data: blob: https:; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; media-src 'self' blob:; script-src 'self'; frame-src 'self' https://www.youtube.com https://www.youtube-nocookie.com https://drive.google.com; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'");
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
if (is_https()) header('Strict-Transport-Security: max-age=15552000');

$path = rawurldecode((string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
$path = '/' . ltrim($path, '/');
if (str_starts_with($path, '/index.php')) $path = substr($path, 10) ?: '/';
if (strlen($path) > 1 && str_ends_with($path, '/')) {
    $qsv = $_SERVER['QUERY_STRING'] ?? '';
    header('Location: ' . rtrim($path, '/') . ($qsv ? '?' . $qsv : ''), true, 301);
    exit;
}
Ctx::$path = $path;

// ----------------------------------------------------------------- Chưa cài đặt -> trình cài đặt
if (!is_installed()) {
    require APP . '/install.php';
    exit;
}

foreach (['auth', 'home', 'feed', 'forum', 'documents', 'clubs', 'alumni', 'confessions', 'profile', 'admin', 'admin_users'] as $mod) {
    require APP . "/routes/$mod.php";
}

$obLevel = ob_get_level();
$status = 200;
try {
    init_request();
    $method = Ctx::$method;
    $handler = null;
    foreach ($ROUTES as [$m, $rx, $keys, $fn]) {
        if ($m !== $method) continue;
        if (preg_match($rx, $path, $mm)) {
            foreach ($keys as $i => $k) Ctx::$params[$k] = $mm[$i + 1];
            $handler = $fn;
            break;
        }
    }
    if (!$handler) throw new HttpError(404);
    if ($method === 'POST') {
        if (empty($_POST) && empty($_FILES) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            throw new HttpError(413);
        }
        verify_csrf();
    }
    $handler();
    throw new HttpError(500, 'Trang không trả về nội dung.');
} catch (Done $d) {
    // phản hồi đã gửi xong
} catch (Redirect $r) {
    while (ob_get_level() > $obLevel) ob_end_clean();
    header('Location: ' . safe_local($r->url), true, 303);
} catch (Throwable $err) {
    while (ob_get_level() > $obLevel) ob_end_clean();
    $status = $err instanceof HttpError ? $err->status : 500;
    if ($status === 500) error_log('[lỗi] ' . $path . ' ' . $err->getMessage() . ' @ ' . $err->getFile() . ':' . $err->getLine());
    if ($status === 413 && safe_referer()) {
        flash('error', 'Tệp hoặc nội dung quá lớn (tối đa ' . max_upload_mb() . ' MB).');
        header('Location: ' . safe_referer(), true, 303);
    } else {
        $titles = [400 => 'Yêu cầu không hợp lệ', 403 => 'Không có quyền truy cập', 404 => 'Không tìm thấy trang', 413 => 'Tệp quá lớn', 429 => 'Bạn thao tác quá nhanh', 500 => 'Có lỗi xảy ra'];
        $defaults = [404 => 'Trang bạn tìm không tồn tại hoặc đã bị gỡ.', 403 => 'Bạn không có quyền thực hiện thao tác này.', 429 => 'Vui lòng chờ một lát rồi thử lại.', 413 => 'Tệp tải lên vượt quá giới hạn cho phép.', 500 => 'Hệ thống gặp sự cố. Vui lòng thử lại sau ít phút.'];
        $msg = ($err instanceof HttpError && $err->getMessage()) ? $err->getMessage() : ($defaults[$status] ?? 'Có lỗi xảy ra.');
        if (is_ajax()) {
            http_response_code($status);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'error' => $msg], JSON_UNESCAPED_UNICODE);
        } else {
            try {
                $t = $titles[$status] ?? 'Lỗi';
                render('<section class="container narrow error-page"><div class="error-code">' . $status . '</div><h1>' . e($t) . '</h1><p class="muted">' . e($msg) . '</p><p><a class="btn" href="/">Về trang chủ</a> '
                    . ($status === 403 && !user() ? '<a class="btn btn-ghost" href="/dang-nhap">Đăng nhập</a>' : '') . '</p></section>', ['title' => $t, 'status' => $status]);
            } catch (Done $d) {
            } catch (Throwable $e2) {
                error_log('[lỗi] ' . $e2->getMessage());
                http_response_code($status);
                header('Content-Type: text/plain; charset=utf-8');
                echo $msg;
            }
        }
    }
}

// ----------------------------------------------------------------- Gửi email trong hàng đợi sau khi trả trang
// (InfinityFree không có cron nên tận dụng các lượt truy cập để gửi dần thư thông báo)
if (function_exists('fastcgi_finish_request')) {
    @fastcgi_finish_request();
    process_mail_queue(5);
} elseif (function_exists('litespeed_finish_request')) {
    @litespeed_finish_request();
    process_mail_queue(5);
} elseif (random_int(1, 3) === 1) {
    process_mail_queue(1);
}
