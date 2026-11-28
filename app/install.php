<?php
/**
 * Trình cài đặt chạy một lần: tạo bảng CSDL, tài khoản Quản trị viên và tệp app/config.php.
 * Khi app/config.php đã tồn tại, trang này tự khoá.
 */
declare(strict_types=1);
require_once APP . '/schema.php';

if (is_installed()) { header('Location: /'); exit; }

$error = '';
$v = [
    'db_host' => trim((string)($_POST['db_host'] ?? '')),
    'db_name' => trim((string)($_POST['db_name'] ?? '')),
    'db_user' => trim((string)($_POST['db_user'] ?? '')),
    'site_url' => rtrim(trim((string)($_POST['site_url'] ?? ((is_https() ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? '')))), '/'),
    'display_name' => trim((string)($_POST['display_name'] ?? '')),
    'username' => strtolower(trim((string)($_POST['username'] ?? ''))),
    'email' => strtolower(trim((string)($_POST['email'] ?? ''))),
];
$checks = [
    'PHP ≥ 8.1' => PHP_VERSION_ID >= 80100,
    'PDO MySQL' => extension_loaded('pdo_mysql'),
    'OpenSSL (gửi Gmail)' => extension_loaded('openssl'),
    'mbstring' => extension_loaded('mbstring'),
    'Ghi được thư mục app/' => is_writable(APP),
    'Ghi được thư mục storage/uploads' => is_dir(UPLOAD_DIR) && is_writable(UPLOAD_DIR),
    'Ghi được thư mục media/ (ảnh)' => is_dir(MEDIA_DIR) && is_writable(MEDIA_DIR),
    'Thư viện ảnh GD' => function_exists('imagecreatefromstring'),
];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $c = (string)($_COOKIE['install_csrf'] ?? '');
    $pw = (string)($_POST['password'] ?? '');
    $dbPass = (string)($_POST['db_pass'] ?? '');
    if ($c === '' || !hash_equals($c, (string)($_POST['_csrf'] ?? ''))) $error = 'Phiên làm việc hết hạn, vui lòng tải lại trang.';
    elseif (!$v['db_host'] || !$v['db_name'] || !$v['db_user']) $error = 'Vui lòng nhập đủ thông tin cơ sở dữ liệu MySQL.';
    elseif (mb_strlen($v['display_name']) < 2) $error = 'Vui lòng nhập họ tên Quản trị viên.';
    elseif (!preg_match('/^[a-z0-9_.]{3,30}$/', $v['username'])) $error = 'Tên đăng nhập chỉ gồm chữ không dấu, số, dấu chấm, gạch dưới (3–30 ký tự).';
    elseif (!valid_email($v['email'])) $error = 'Email Quản trị viên không hợp lệ.';
    elseif ($p = password_problem($pw)) $error = $p;
    elseif ($pw !== (string)($_POST['password2'] ?? '')) $error = 'Hai mật khẩu không khớp.';
    elseif (!preg_match('#^https?://[^/\s]+$#', $v['site_url'])) $error = 'Địa chỉ website không hợp lệ (VD: https://truongthpttongduytan.page.gd).';
    else {
        try {
            $port = 3306; $host = $v['db_host'];
            if (preg_match('/^(.+):(\d+)$/', $host, $m)) { $host = $m[1]; $port = (int)$m[2]; }
            $pdo = db_connect($host, $port, $v['db_name'], $v['db_user'], $dbPass);
            install_schema($pdo);
            $exists = $pdo->prepare('SELECT id FROM users WHERE username = ? OR email = ?');
            $exists->execute([$v['username'], $v['email']]);
            if ($exists->fetch()) {
                $pdo->prepare("UPDATE users SET role = 'admin', email_verified = 1, password_hash = ? WHERE username = ? OR email = ?")
                    ->execute([password_hash($pw, PASSWORD_DEFAULT), $v['username'], $v['email']]);
            } else {
                $pdo->prepare("INSERT INTO users(username, email, password_hash, display_name, role, user_type, email_verified, created_at) VALUES (?,?,?,?, 'admin', 'teacher', 1, ?)")
                    ->execute([$v['username'], $v['email'], password_hash($pw, PASSWORD_DEFAULT), $v['display_name'], time()]);
            }
            // Không tự đưa email Quản trị viên ra chân trang; email liên hệ công khai do Ban quản trị tự nhập trong Cài đặt.
            $config = "<?php\n// Tạo tự động bởi trình cài đặt ngày " . date('d/m/Y H:i') . ". KHÔNG chia sẻ tệp này.\nreturn " . var_export([
                'db_host' => $host, 'db_port' => $port, 'db_name' => $v['db_name'], 'db_user' => $v['db_user'], 'db_pass' => $dbPass,
                'site_url' => $v['site_url'], 'secret' => bin2hex(random_bytes(32)), 'max_upload_mb' => 10,
            ], true) . ";\n";
            if (@file_put_contents(CONFIG_FILE, $config, LOCK_EX) === false) {
                $error = 'Đã tạo CSDL nhưng không ghi được tệp app/config.php. Hãy kiểm tra quyền ghi thư mục app/.';
            } else {
                @chmod(CONFIG_FILE, 0600);
                setcookie('install_csrf', '', time() - 3600, '/');
                header('Content-Type: text/html; charset=utf-8');
                echo '<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Cài đặt xong</title><link rel="stylesheet" href="/public/css/style.css"></head><body><main><div class="container narrow"><div class="card center" style="margin-top:40px">'
                    . '<img src="/public/img/logo.png" alt="" class="auth-logo"><h1>🎉 Cài đặt thành công!</h1><p>Tài khoản Quản trị viên <strong>@' . e($v['username']) . '</strong> đã được tạo.</p>'
                    . '<p class="muted">Bước tiếp theo: đăng nhập → Quản trị → <strong>Email (Gmail)</strong> để thêm Gmail gửi mã xác minh và thông báo.</p>'
                    . '<p><a class="btn" href="/dang-nhap">Đăng nhập ngay</a></p></div></div></main></body></html>';
                exit;
            }
        } catch (PDOException $e) {
            $msg = $e->getMessage();
            $error = 'Không kết nối được MySQL: ' . (str_contains($msg, 'Access denied') ? 'sai tên người dùng hoặc mật khẩu MySQL.' : (str_contains($msg, 'Unknown database') ? 'tên cơ sở dữ liệu không tồn tại.' : $msg));
        } catch (Throwable $e) {
            $error = 'Lỗi khi cài đặt: ' . $e->getMessage();
        }
    }
}

$csrf = (string)($_COOKIE['install_csrf'] ?? '');
if (!preg_match('/^[a-f0-9]{32}$/', $csrf)) { $csrf = bin2hex(random_bytes(16)); setcookie('install_csrf', $csrf, ['expires' => time() + 7200, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => is_https()]); }
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
?><!doctype html>
<html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Cài đặt – Cổng cộng đồng THPT Tống Duy Tân</title><link rel="icon" href="/public/img/favicon.png"><link rel="stylesheet" href="/public/css/style.css"></head>
<body><main><div class="container auth-wrap">
<form class="card form auth-card" method="post" action="/" autocomplete="off">
  <img src="/public/img/logo.png" alt="Logo Trường THPT Tống Duy Tân" class="auth-logo">
  <h1>Cài đặt website</h1>
  <p class="muted">Cổng cộng đồng & học tập – Trường THPT Tống Duy Tân. Trang này chỉ hiện một lần.</p>
  <?= $error ? '<div class="flash flash-error">' . e($error) . '</div>' : '' ?>
  <ul class="small check-list">
    <?php foreach ($checks as $label => $ok): ?><li><?= $ok ? '✅' : '❌' ?> <?= e($label) ?></li><?php endforeach; ?>
  </ul>
  <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
  <h2>1. Cơ sở dữ liệu MySQL</h2>
  <p class="small muted">Trên InfinityFree: vào <strong>MySQL Databases</strong> → tạo CSDL → sao chép <em>MySQL Hostname</em>, <em>Database Name</em>, <em>MySQL Username</em>, mật khẩu (chính là mật khẩu tài khoản hosting – xem ở mục <em>Account Details</em>).</p>
  <div class="row-2">
    <?= field('MySQL Hostname', '<input name="db_host" required value="' . e($v['db_host']) . '" placeholder="sql123.infinityfree.com">') ?>
    <?= field('Tên cơ sở dữ liệu', '<input name="db_name" required value="' . e($v['db_name']) . '" placeholder="if0_43548233_tdt">') ?>
  </div>
  <div class="row-2">
    <?= field('MySQL Username', '<input name="db_user" required value="' . e($v['db_user']) . '" placeholder="if0_43548233">') ?>
    <?= field('Mật khẩu MySQL', '<input name="db_pass" type="password" autocomplete="new-password">') ?>
  </div>
  <?= field('Địa chỉ website', '<input name="site_url" required value="' . e($v['site_url']) . '">', 'Dùng https:// nếu đã cài chứng chỉ SSL') ?>
  <h2>2. Tài khoản Quản trị viên</h2>
  <div class="row-2">
    <?= field('Họ và tên', '<input name="display_name" required maxlength="60" value="' . e($v['display_name']) . '" placeholder="Ban quản trị THPT Tống Duy Tân">') ?>
    <?= field('Tên đăng nhập', '<input name="username" required maxlength="30" value="' . e($v['username']) . '" placeholder="vd: bqt.tongduytan">', 'Chữ không dấu, số, dấu chấm, gạch dưới') ?>
  </div>
  <?= field('Email Quản trị viên', '<input name="email" type="email" required value="' . e($v['email']) . '" placeholder="ban.quan.tri@gmail.com">') ?>
  <div class="row-2">
    <?= field('Mật khẩu', '<input name="password" type="password" required minlength="8" autocomplete="new-password">', 'Ít nhất 8 ký tự, có cả chữ và số') ?>
    <?= field('Nhập lại mật khẩu', '<input name="password2" type="password" required minlength="8" autocomplete="new-password">') ?>
  </div>
  <button class="btn btn-block">Cài đặt</button>
</form>
</div></main></body></html>
