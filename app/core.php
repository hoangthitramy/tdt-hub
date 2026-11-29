<?php
/**
 * Cổng cộng đồng THPT Tống Duy Tân – lõi ứng dụng (PHP 8 + MySQL)
 * Chạy được trên hosting miễn phí InfinityFree.
 */
declare(strict_types=1);

const APP_VERSION = '5.3.2';
define('ROOT', dirname(__DIR__));
define('APP', __DIR__);
define('STORAGE', ROOT . '/storage');
define('UPLOAD_DIR', STORAGE . '/uploads');
define('MEDIA_DIR', ROOT . '/media');
// Bản chạy thử trên máy đặt cấu hình ngoài thư mục website (xem chay-thu/router.php)
define('CONFIG_FILE', defined('LOCAL_CONFIG_FILE') ? LOCAL_CONFIG_FILE : APP . '/config.php');

date_default_timezone_set('Asia/Ho_Chi_Minh');
mb_internal_encoding('UTF-8');

require APP . '/constants.php';

class HttpError extends Exception {
    public int $status;
    public function __construct(int $status, string $message = '') { parent::__construct($message); $this->status = $status; }
}
class Redirect extends Exception {
    public string $url;
    public function __construct(string $url) { parent::__construct('redirect'); $this->url = $url; }
}
class Done extends Exception {}

// ============================================================================
// Cấu hình & CSDL
// ============================================================================
function cfg(string $key, $default = null) {
    static $c = null;
    if ($c === null) $c = is_file(CONFIG_FILE) ? (require CONFIG_FILE) : [];
    return $c[$key] ?? $default;
}
function is_installed(): bool { return is_file(CONFIG_FILE); }

function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $pdo = db_connect(cfg('db_host'), (int)cfg('db_port', 3306), cfg('db_name'), cfg('db_user'), cfg('db_pass'));
    return $pdo;
}
function db_connect(string $host, int $port, string $name, string $user, string $pass): PDO {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_STRINGIFY_FETCHES => false,
    ]);
    $pdo->exec("SET time_zone = '+07:00', SESSION sql_mode = 'STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION'");
    return $pdo;
}
function q(string $sql, array $p = []): PDOStatement {
    $st = db()->prepare($sql);
    foreach (array_values($p) as $i => $v) {
        $type = is_int($v) ? PDO::PARAM_INT : (is_bool($v) ? PDO::PARAM_INT : ($v === null ? PDO::PARAM_NULL : PDO::PARAM_STR));
        $st->bindValue($i + 1, is_bool($v) ? (int)$v : $v, $type);
    }
    $st->execute();
    return $st;
}
function row(string $sql, array $p = []): ?array { $r = q($sql, $p)->fetch(); return $r === false ? null : $r; }
function rows(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(); }
function val(string $sql, array $p = []) { $r = q($sql, $p)->fetchColumn(); return $r === false ? null : $r; }
function run(string $sql, array $p = []): int { return q($sql, $p)->rowCount(); }
function last_id(): int { return (int)db()->lastInsertId(); }
function tx(callable $fn) {
    $pdo = db();
    $pdo->beginTransaction();
    try { $r = $fn(); $pdo->commit(); return $r; } catch (Throwable $e) { $pdo->rollBack(); throw $e; }
}
function like_escape_raw(string $s): string { return addcslashes($s, '%_\\'); }
function like_escape(string $s): string { return '%' . addcslashes($s, '%_\\') . '%'; }

// ---------------------------------------------------------------- Cài đặt
function setting(string $key): string {
    static $cache = null;
    if ($key === '__reset') { $cache = null; return ''; }
    if ($cache === null) {
        $cache = [];
        foreach (rows('SELECT k, v FROM settings') as $r) $cache[$r['k']] = (string)$r['v'];
    }
    return $cache[$key] ?? (DEFAULT_SETTINGS[$key] ?? '');
}
function brand(): string { return setting('brand_name') ?: 'TDT Hub'; }
function set_setting(string $key, string $value): void {
    run('INSERT INTO settings(k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)', [$key, $value]);
    setting('__reset');
}

// ============================================================================
// Ngữ cảnh yêu cầu
// ============================================================================
final class Ctx {
    public static ?array $user = null;
    public static string $path = '/';
    public static string $method = 'GET';
    public static array $params = [];
    public static ?array $flash = null;
    public static string $csrf = '';
    public static string $ip = '';
}
function user(): ?array { return Ctx::$user; }
function uid(): ?int { return Ctx::$user ? (int)Ctx::$user['id'] : null; }
function is_mod(): bool { return Ctx::$user && in_array(Ctx::$user['role'], ['mod', 'admin'], true); }
function is_admin(): bool { return Ctx::$user && Ctx::$user['role'] === 'admin'; }
function param(string $k): string { return (string)(Ctx::$params[$k] ?? ''); }
function qs(string $k): string { $v = $_GET[$k] ?? ''; return is_string($v) ? trim($v) : ''; }
function b(string $k): string { $v = $_POST[$k] ?? ''; return is_string($v) ? $v : ''; }
function is_ajax(): bool { return ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch'; }
function is_https(): bool {
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || (($_SERVER['SERVER_PORT'] ?? '') == 443);
}
function client_ip(): string {
    foreach (['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'] as $h) {
        if (!empty($_SERVER[$h])) {
            $ip = trim(explode(',', (string)$_SERVER[$h])[0]);
            if (filter_var($ip, FILTER_VALIDATE_IP)) return $ip;
        }
    }
    return '0.0.0.0';
}
function site_url(): string {
    $u = rtrim((string)cfg('site_url', ''), '/');
    if ($u && is_https() && str_starts_with($u, 'http://')) $u = 'https://' . substr($u, 7);
    if ($u) return $u;
    return (is_https() ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
}

function set_cookie(string $name, string $value, int $maxAge, bool $httpOnly = true): void {
    setcookie($name, $value, [
        'expires' => $maxAge > 0 ? time() + $maxAge : time() - 3600,
        'path' => '/', 'secure' => is_https(), 'httponly' => $httpOnly, 'samesite' => 'Lax',
    ]);
}

// ---------------------------------------------------------------- Bảo mật
function secret(): string { return (string)cfg('secret', 'chua-cai-dat'); }
function sign(string $v): string { return $v . '.' . rtrim(strtr(base64_encode(hash_hmac('sha256', $v, secret(), true)), '+/', '-_'), '='); }
function unsign(?string $s): ?string {
    if (!$s || !is_string($s)) return null;
    $i = strrpos($s, '.');
    if ($i === false || $i < 1) return null;
    $v = substr($s, 0, $i);
    return hash_equals(sign($v), $s) ? $v : null;
}
function token(int $bytes = 32): string { return rtrim(strtr(base64_encode(random_bytes($bytes)), '+/', '-_'), '='); }
function ip_hash(string $ip): string { return substr(hash_hmac('sha256', 'ip:' . $ip, secret()), 0, 32); }

function encrypt_secret(string $plain): string {
    if ($plain === '') return '';
    $key = hash('sha256', secret(), true);
    $iv = random_bytes(12);
    $ct = openssl_encrypt($plain, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
    return base64_encode($iv . $tag . $ct);
}
function decrypt_secret(string $enc): string {
    if ($enc === '') return '';
    $raw = base64_decode($enc, true);
    if ($raw === false || strlen($raw) < 29) return '';
    $key = hash('sha256', secret(), true);
    $out = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', $key, OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
    return $out === false ? '' : $out;
}

/** Giới hạn tần suất (lưu trong CSDL vì PHP không giữ bộ nhớ giữa các yêu cầu). Trả về true nếu còn được phép. */
function rate_limit(string $key, int $max, int $windowSec): bool {
    $key = substr($key, 0, 120);
    $now = time();
    if (random_int(1, 200) === 1) run('DELETE FROM rate_limits WHERE t < ?', [$now - 86400 * 2]);
    $n = (int)val('SELECT COUNT(*) FROM rate_limits WHERE k = ? AND t > ?', [$key, $now - $windowSec]);
    if ($n >= $max) return false;
    run('INSERT INTO rate_limits(k, t) VALUES (?, ?)', [$key, $now]);
    return true;
}

/** Còn được phép không (không ghi nhận lượt) */
function rate_ok(string $key, int $max, int $windowSec): bool {
    return (int)val('SELECT COUNT(*) FROM rate_limits WHERE k = ? AND t > ?', [substr($key, 0, 120), time() - $windowSec]) < $max;
}
/** Ghi nhận một lượt (dùng cùng rate_ok khi chỉ muốn đếm lượt thất bại hoặc lượt thành công) */
function rate_add(string $key): void {
    run('INSERT INTO rate_limits(k, t) VALUES (?, ?)', [substr($key, 0, 120), time()]);
}
/** Số phút phải chờ đến khi lượt cũ nhất hết hạn, dạng "7 phút" */
function rate_wait(string $key, int $windowSec): string {
    $oldest = (int)val('SELECT MIN(t) FROM rate_limits WHERE k = ? AND t > ?', [substr($key, 0, 120), time() - $windowSec]);
    $min = $oldest ? max(1, (int)ceil(($oldest + $windowSec - time()) / 60)) : 1;
    return $min . ' phút';
}

function password_problem(string $pw): ?string {
    if (mb_strlen($pw) < 8) return 'Mật khẩu phải có ít nhất 8 ký tự.';
    if (strlen($pw) > 200) return 'Mật khẩu quá dài.';
    if (!preg_match('/[A-Za-z]/', $pw) || !preg_match('/[0-9]/', $pw)) return 'Mật khẩu cần có cả chữ và số.';
    if (preg_match('/^(12345678|password|matkhau)/i', $pw)) return 'Mật khẩu quá dễ đoán.';
    return null;
}
function valid_email(string $e): bool { return (bool)filter_var($e, FILTER_VALIDATE_EMAIL) && strlen($e) <= 120; }

// ---------------------------------------------------------------- Khởi tạo yêu cầu
function init_request(): void {
    Ctx::$ip = client_ip();
    if ((int)setting('schema_version') < SCHEMA_VERSION) migrate_schema();
    Ctx::$method = $_SERVER['REQUEST_METHOD'] === 'HEAD' ? 'GET' : (string)$_SERVER['REQUEST_METHOD'];
    // CSRF – double-submit cookie
    $c = $_COOKIE['csrf'] ?? '';
    if (is_string($c) && preg_match('/^[\w-]{20,}$/', $c)) Ctx::$csrf = $c;
    else { Ctx::$csrf = token(24); set_cookie('csrf', Ctx::$csrf, 86400 * 365); }
    // Flash
    if (!empty($_COOKIE['flash'])) {
        $v = unsign((string)$_COOKIE['flash']);
        if ($v) { $d = json_decode((string)base64_decode(strtr($v, '-_', '+/')), true); if (is_array($d)) Ctx::$flash = $d; }
        set_cookie('flash', '', -1);
    }
    // Phiên đăng nhập
    $sid = $_COOKIE['sid'] ?? '';
    if (is_string($sid) && strlen($sid) > 20) {
        $u = row('SELECT u.* FROM sessions s JOIN users u ON u.id = s.user_id WHERE s.id = ? AND s.expires_at > ?', [hash('sha256', $sid), time()]);
        if ($u) {
            if ((int)$u['is_banned']) {
                run('DELETE FROM sessions WHERE user_id = ?', [$u['id']]);
                set_cookie('sid', '', -1);
                Ctx::$flash = ['type' => 'error', 'msg' => 'Tài khoản của bạn đã bị khoá' . ($u['ban_reason'] ? ': ' . $u['ban_reason'] : '.')];
            } else {
                Ctx::$user = $u;
                if (!$u['last_seen'] || time() - (int)$u['last_seen'] > 300) run('UPDATE users SET last_seen = ? WHERE id = ?', [time(), $u['id']]);
            }
        } else set_cookie('sid', '', -1);
    }
}
function verify_csrf(): void {
    $t = b('_csrf') ?: (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    $c = (string)($_COOKIE['csrf'] ?? '');
    if ($c === '' || $t === '' || !hash_equals($c, $t)) {
        throw new HttpError(403, 'Phiên làm việc đã hết hạn hoặc không hợp lệ. Vui lòng tải lại trang và thử lại.');
    }
}

/** Mô tả ngắn thiết bị/trình duyệt từ User-Agent (dùng cho lịch sử đăng nhập) */
function device_label(?string $ua = null): string {
    $ua = (string)($ua ?? ($_SERVER['HTTP_USER_AGENT'] ?? ''));
    $os = match (true) {
        (bool)preg_match('/iPhone|iPad/i', $ua) => 'iPhone/iPad', (bool)preg_match('/Android/i', $ua) => 'Android',
        (bool)preg_match('/Windows/i', $ua) => 'Windows', (bool)preg_match('/Mac OS X|Macintosh/i', $ua) => 'Mac',
        (bool)preg_match('/Linux/i', $ua) => 'Linux', default => 'Không rõ',
    };
    $br = match (true) {
        (bool)preg_match('/Zalo/i', $ua) => 'Zalo', (bool)preg_match('/FBAN|FBAV/i', $ua) => 'Facebook app',
        (bool)preg_match('/Edg\//i', $ua) => 'Edge', (bool)preg_match('/OPR\//i', $ua) => 'Opera', (bool)preg_match('/CocCoc/i', $ua) => 'Cốc Cốc',
        (bool)preg_match('/Chrome\//i', $ua) => 'Chrome', (bool)preg_match('/Firefox\//i', $ua) => 'Firefox', (bool)preg_match('/Safari\//i', $ua) => 'Safari',
        default => 'Trình duyệt khác',
    };
    return "$br · $os";
}
function create_session(int $userId): void {
    $t = token(32);
    $days = 30;
    run('INSERT INTO sessions(id, user_id, created_at, expires_at, ip, ua) VALUES (?,?,?,?,?,?)',
        [hash('sha256', $t), $userId, time(), time() + $days * 86400, Ctx::$ip, mb_substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 200)]);
    set_cookie('sid', $t, $days * 86400);
    if (random_int(1, 50) === 1) run('DELETE FROM sessions WHERE expires_at < ?', [time()]);
}

function flash(string $type, string $msg): void {
    $v = rtrim(strtr(base64_encode((string)json_encode(['type' => $type, 'msg' => $msg], JSON_UNESCAPED_UNICODE)), '+/', '-_'), '=');
    set_cookie('flash', sign($v), 60);
}
function safe_local(?string $url, string $fallback = '/'): string {
    return is_string($url) && str_starts_with($url, '/') && !str_starts_with($url, '//') && !str_contains($url, '\\') ? $url : $fallback;
}
function redirect(string $url, ?string $msg = null, string $type = 'success'): never {
    if ($msg !== null) flash($type, $msg);
    header('Location: ' . safe_local($url), true, 303);
    header('Cache-Control: no-store');
    throw new Done();
}
function safe_referer(): ?string {
    $ref = $_SERVER['HTTP_REFERER'] ?? '';
    if (!$ref) return null;
    $u = parse_url($ref);
    if (!$u || ($u['host'] ?? '') !== parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST)) return null;
    return ($u['path'] ?? '/') . (isset($u['query']) ? '?' . $u['query'] : '');
}
function back(string $fallback = '/', ?string $msg = null, string $type = 'success'): never { redirect(safe_referer() ?: $fallback, $msg, $type); }
function json_out(array $data, int $status = 200): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    throw new Done();
}

function require_user(bool $needVerified = true): array {
    if (!Ctx::$user) {
        flash('info', 'Vui lòng đăng nhập để tiếp tục.');
        $next = Ctx::$method === 'GET' ? ($_SERVER['REQUEST_URI'] ?? '/') : (safe_referer() ?: '/');
        throw new Redirect('/dang-nhap?next=' . rawurlencode($next));
    }
    if ($needVerified && !(int)Ctx::$user['email_verified'] && email_verification_on()) {
        flash('info', 'Bạn cần xác minh email trước khi thực hiện thao tác này.');
        throw new Redirect('/xac-minh-email');
    }
    return Ctx::$user;
}
function require_mod(): void { require_user(); if (!is_mod()) throw new HttpError(403, 'Bạn không có quyền truy cập trang này.'); }
function require_admin(): void { require_user(); if (!is_admin()) throw new HttpError(403, 'Chỉ Quản trị viên mới thực hiện được thao tác này.'); }

// ============================================================================
// Thông báo & nhật ký
// ============================================================================
function notify(?int $userId, string $text, ?string $link = null, bool $email = true): void {
    if (!$userId) return;
    run('INSERT INTO notifications(user_id, text, link, created_at) VALUES (?,?,?,?)', [$userId, $text, $link, time()]);
    if ($email && mail_enabled()) {
        $u = row('SELECT email, display_name, email_notify, email_verified, is_banned FROM users WHERE id = ?', [$userId]);
        if ($u && (int)$u['email_notify'] && (int)$u['email_verified'] && !(int)$u['is_banned']) {
            queue_mail($u['email'], mb_substr($text, 0, 120), mail_template('Bạn có thông báo mới', [
                'Chào ' . $u['display_name'] . ',', $text,
            ], $link ? site_url() . $link : site_url() . '/thong-bao', 'Xem chi tiết'));
        }
    }
}
function audit(?int $userId, string $action, ?string $detail = null): void {
    run('INSERT INTO audit_log(user_id, action, detail, ip, created_at) VALUES (?,?,?,?,?)', [$userId, $action, $detail ? mb_substr($detail, 0, 500) : null, Ctx::$ip, time()]);
}

// ============================================================================
// Kiểm duyệt nội dung
// ============================================================================
function words_regex(array $words): ?string {
    $list = array_values(array_filter(array_map(fn($w) => preg_quote(trim($w), '/'), $words), fn($w) => $w !== ''));
    if (!$list) return null;
    return '/(?<![\p{L}\p{N}])(' . implode('|', $list) . ')(?![\p{L}\p{N}])/iu';
}
function find_banned(string $text): array {
    $rx = words_regex(explode(',', setting('banned_words')));
    if (!$rx || $text === '') return [];
    preg_match_all($rx, $text, $m);
    return array_values(array_unique(array_map(fn($x) => mb_strtolower($x), $m[1] ?? [])));
}
function is_sensitive(string $text): bool { $rx = words_regex(SENSITIVE_WORDS); return $text !== '' && $rx && preg_match($rx, $text); }
function has_personal_info(string $t): bool {
    return (bool)preg_match('/(?:\+?84|0)(?:[\s.-]?\d){9,10}\b/', $t) || (bool)preg_match('/[^\s@]+@[^\s@]+\.[a-z]{2,}/i', $t);
}

// ============================================================================
// Tiện ích chuỗi / thời gian
// ============================================================================
function e($s): string { return htmlspecialchars((string)($s ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function trim_str($v, int $max): string { return mb_substr(trim(str_replace("\r\n", "\n", (string)$v)), 0, $max); }
function to_int($v, int $d = 0): int { return is_numeric($v) ? (int)$v : $d; }
function fmt_date($ts): string { return $ts ? date('d/m/Y', (int)$ts) : ''; }
function fmt_datetime($ts): string { return $ts ? date('H:i d/m/Y', (int)$ts) : ''; }
function vn_weekday(): string {
    $d = ['Chủ nhật', 'Thứ Hai', 'Thứ Ba', 'Thứ Tư', 'Thứ Năm', 'Thứ Sáu', 'Thứ Bảy'][(int)date('w')];
    return $d . ', ngày ' . date('d/m/Y');
}
function vn_date(?string $ymd): string { return $ymd ? implode('/', array_reverse(explode('-', $ymd))) : ''; }
function time_ago($ts): string {
    if (!$ts) return '';
    $s = time() - (int)$ts;
    if ($s < 60) return 'vừa xong';
    if ($s < 3600) return floor($s / 60) . ' phút trước';
    if ($s < 86400) return floor($s / 3600) . ' giờ trước';
    if ($s < 86400 * 7) return floor($s / 86400) . ' ngày trước';
    return fmt_date($ts);
}
function time_tag($ts): string { return '<time datetime="' . e(date('c', (int)$ts)) . '" title="' . e(fmt_datetime($ts)) . '">' . e(time_ago($ts)) . '</time>'; }
function strip_accents(string $s): string {
    $s = str_replace(['đ', 'Đ'], ['d', 'D'], $s);
    if (class_exists('Normalizer')) return preg_replace('/\p{Mn}/u', '', Normalizer::normalize($s, Normalizer::FORM_D));
    $t = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s);
    return $t === false ? $s : $t;
}
function slugify(string $s): string {
    $s = strtolower(strip_accents($s));
    $s = trim((string)preg_replace('/[^a-z0-9]+/', '-', $s), '-');
    return substr($s, 0, 80) ?: 'muc';
}
/** Định dạng văn bản người dùng: escape, **đậm**, tự động tạo link, xuống dòng. */
function format_text(?string $s): string {
    $t = e(trim(str_replace("\r\n", "\n", (string)$s)));
    $t = preg_replace('/\*\*([^*\n]{1,300})\*\*/u', '<strong>$1</strong>', $t);
    $t = preg_replace_callback('/(^|[\s(])(https?:\/\/[^\s<]{3,500})/u', function ($m) {
        $url = $m[2];
        $clean = rtrim($url, '.,;:!?)');
        $tail = substr($url, strlen($clean));
        $label = mb_strlen($clean) > 60 ? mb_substr($clean, 0, 57) . '…' : $clean;
        return $m[1] . '<a href="' . $clean . '" target="_blank" rel="nofollow noopener ugc">' . $label . '</a>' . $tail;
    }, $t);
    $paras = preg_split('/\n{2,}/', $t);
    return implode('', array_map(fn($p) => '<p>' . str_replace("\n", '<br>', $p) . '</p>', $paras));
}
/** Văn bản bài viết/bình luận: như format_text + #hashtag + @nhắc tên (chỉ xử lý phần chữ, không đụng vào thẻ HTML/liên kết) */
function rich_text(?string $s): string {
    $html = format_text($s);
    $parts = preg_split('#(<a\b[^>]*>.*?</a>|<[^>]+>)#su', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
    foreach ($parts as $i => $p) {
        if ($p === '' || $p[0] === '<') continue;
        $p = preg_replace_callback('/(?<![\p{L}\p{N}_&;\/#])#([\p{L}\p{N}_]{2,40})/u', fn($m) => '<a class="hashtag" href="/hashtag/' . rawurlencode(mb_strtolower($m[1])) . '">#' . $m[1] . '</a>', $p);
        $p = preg_replace_callback('/(?<![\p{L}\p{N}_.@])@([a-z0-9_.]{3,30})/', fn($m) => '<a class="mention" href="/thanh-vien/' . $m[1] . '">@' . $m[1] . '</a>', $p);
        $parts[$i] = $p;
    }
    return implode('', $parts);
}
function extract_tags(?string $s): array {
    preg_match_all('/(?<![\p{L}\p{N}_&;\/#])#([\p{L}\p{N}_]{2,40})/u', (string)$s, $m);
    return array_slice(array_values(array_unique(array_map(fn($t) => mb_strtolower($t), $m[1]))), 0, 10);
}
function extract_mentions(?string $s): array {
    preg_match_all('/(?<![\p{L}\p{N}_.@])@([a-z0-9_.]{3,30})/', (string)$s, $m);
    return array_slice(array_values(array_unique($m[1])), 0, 5);
}
/** Mã video YouTube đầu tiên trong văn bản (để nhúng trình phát) */
function youtube_id(?string $s): ?string {
    if (preg_match('~(?:youtube\.com/(?:watch\?(?:[^\s]*&)?v=|shorts/|embed/)|youtu\.be/)([A-Za-z0-9_-]{11})~', (string)$s, $m)) return $m[1];
    return null;
}
function excerpt(?string $s, int $n = 160): string {
    $t = trim((string)preg_replace('/\s+/u', ' ', str_replace('**', '', (string)$s)));
    return mb_strlen($t) > $n ? rtrim(mb_substr($t, 0, $n - 1)) . '…' : $t;
}
function format_bytes($b): string {
    $b = (int)$b;
    if (!$b) return '';
    if ($b < 1024) return $b . ' B';
    if ($b < 1048576) return round($b / 1024) . ' KB';
    return number_format($b / 1048576, 1) . ' MB';
}
function initials(?string $name): string {
    $clean = trim((string)preg_replace('/\([^)]*\)|[^\p{L}\p{N}\s]/u', ' ', (string)$name));
    $parts = preg_split('/\s+/u', $clean !== '' ? $clean : '?');
    $a = count($parts) > 1 ? mb_substr($parts[count($parts) - 2], 0, 1) . mb_substr($parts[count($parts) - 1], 0, 1) : mb_substr($parts[0], 0, 2);
    return mb_strtoupper($a);
}
/** Tên gọi thân mật: chữ cuối của họ tên (bỏ phần trong ngoặc) */
function first_name(?string $name): string {
    $clean = trim((string)preg_replace('/\([^)]*\)|[^\p{L}\s]/u', ' ', (string)$name));
    $parts = preg_split('/\s+/u', $clean);
    return $clean !== '' ? (string)end($parts) : 'Bạn';
}
function avatar(?array $u, string $size = ''): string {
    if (!$u || empty($u['id'])) return '<span class="avatar ' . e($size) . ' anon">?</span>';
    if (!empty($u['avatar'])) return '<img class="avatar ' . e($size) . '" src="/' . e($u['avatar']) . '" alt="" loading="lazy">';
    $c = AVATAR_COLORS[((int)$u['id']) % count(AVATAR_COLORS)];
    return '<span class="avatar ' . e($size) . '" style="background:' . $c . '">' . e(initials($u['display_name'] ?? '?')) . '</span>';
}
function max_upload_mb(): int {
    $toBytes = function ($v) { $v = trim((string)$v); $n = (float)$v; $u = strtolower(substr($v, -1));
        return (int)($u === 'g' ? $n * 1073741824 : ($u === 'm' ? $n * 1048576 : ($u === 'k' ? $n * 1024 : $n))); };
    $lim = min(array_filter([$toBytes(ini_get('upload_max_filesize')), $toBytes(ini_get('post_max_size'))]) ?: [10485760]);
    return max(1, min((int)cfg('max_upload_mb', 10), (int)floor($lim / 1048576)));
}

require APP . '/schema.php';
require APP . '/media.php';
require APP . '/mailer.php';
require APP . '/icons.php';
require APP . '/views.php';
