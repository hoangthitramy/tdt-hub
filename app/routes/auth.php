<?php
declare(strict_types=1);

function safe_next(?string $n): string {
    return is_string($n) && str_starts_with($n, '/') && !str_starts_with($n, '//') && !str_starts_with($n, '/dang-') ? $n : '/';
}
function auth_logo(): string { return '<img src="/public/img/logo.png" alt="Logo Trường THPT Tống Duy Tân" class="auth-logo" width="110" height="95">'; }

function register_form(array $v = [], string $error = ''): never {
    $allow = setting('allow_registration') === '1';
    $year = (int)date('Y');
    start(); ?>
<div class="container auth-wrap"><form class="card form auth-card" method="post" action="/dang-ky" novalidate>
  <?= auth_logo() ?>
  <h1>Tạo tài khoản</h1>
  <p class="muted">Tham gia cộng đồng học sinh, cựu học sinh &amp; thầy cô THPT Tống Duy Tân.</p>
  <?php if (!$allow): ?><div class="flash flash-error">Hiện Ban quản trị đang tạm dừng đăng ký thành viên mới.</div><?php endif; ?>
  <?= flash_box($error) ?>
  <?= csrf_field() ?>
  <input type="text" name="website" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
  <?= field('Họ và tên *', '<input name="display_name" required maxlength="60" value="' . e($v['display_name'] ?? '') . '" autocomplete="name" placeholder="VD: Nguyễn Văn An">') ?>
  <div class="row-2">
    <?= field('Tên đăng nhập *', '<input name="username" required minlength="3" maxlength="30" pattern="[a-zA-Z0-9_.]+" value="' . e($v['username'] ?? '') . '" autocomplete="username" placeholder="vd: an.nguyen">', 'Chữ không dấu, số, dấu chấm hoặc gạch dưới') ?>
    <?= field('Email *', '<input name="email" type="email" required maxlength="120" value="' . e($v['email'] ?? '') . '" autocomplete="email" placeholder="ban@gmail.com">', mail_enabled() ? 'Mã xác minh sẽ được gửi tới email này' : null) ?>
  </div>
  <div class="row-2">
    <?= field('Mật khẩu *', '<input name="password" type="password" required minlength="8" autocomplete="new-password">', 'Ít nhất 8 ký tự, có cả chữ và số') ?>
    <?= field('Nhập lại mật khẩu *', '<input name="password2" type="password" required minlength="8" autocomplete="new-password">') ?>
  </div>
  <div class="row-2">
    <?= field('Bạn là *', '<select name="user_type" required>' . options(USER_TYPES, $v['user_type'] ?? 'student') . '</select>') ?>
    <?= field('Lớp (nếu là học sinh/GVCN)', '<input name="class_name" maxlength="20" value="' . e($v['class_name'] ?? '') . '" placeholder="VD: 12A1">') ?>
  </div>
  <?= field('Năm tốt nghiệp (cựu học sinh)', '<input name="grad_year" type="number" min="1960" max="' . ($year + 3) . '" value="' . e($v['grad_year'] ?? '') . '" placeholder="VD: 2015">') ?>
  <label class="check"><input type="checkbox" name="agree" value="1" required<?= chk(!empty($v['agree'])) ?>> Tôi đã đọc và đồng ý với <a href="/noi-quy" target="_blank">Nội quy cộng đồng</a> và <a href="/quyen-rieng-tu" target="_blank">Chính sách quyền riêng tư</a></label>
  <button class="btn btn-block"<?= $allow ? '' : ' disabled' ?>>Đăng ký</button>
  <p class="center small">Đã có tài khoản? <a href="/dang-nhap">Đăng nhập</a></p>
</form></div>
<?php end_render(['title' => 'Đăng ký thành viên', 'status' => $error ? 400 : 200]);
}

get('/dang-ky', function () { if (user()) redirect('/'); register_form(); });

post('/dang-ky', function () {
    if (user()) redirect('/');
    if (setting('allow_registration') !== '1') register_form($_POST, 'Đăng ký đang tạm đóng.');
    if (b('website') !== '') redirect('/');
    if (!rate_limit('register-try:' . Ctx::$ip, 40, 900)) register_form($_POST, 'Bạn thao tác quá nhanh. Vui lòng thử lại sau ' . rate_wait('register-try:' . Ctx::$ip, 900) . '.');
    if (!rate_ok('register:' . Ctx::$ip, 15, 3600)) register_form($_POST, 'Mạng bạn đang dùng vừa tạo nhiều tài khoản. Vui lòng thử lại sau ' . rate_wait('register:' . Ctx::$ip, 3600) . '.');
    $year = (int)date('Y');
    $v = [
        'display_name' => preg_replace('/\s+/u', ' ', trim_str(b('display_name'), 60)),
        'username' => strtolower(trim_str(b('username'), 30)),
        'email' => strtolower(trim_str(b('email'), 120)),
        'user_type' => isset(USER_TYPES[b('user_type')]) ? b('user_type') : 'student',
        'class_name' => mb_strtoupper(trim_str(b('class_name'), 20)),
        'grad_year' => to_int(b('grad_year'), 0) ?: null,
        'agree' => b('agree') === '1',
    ];
    $pw = b('password');
    $err = null;
    if (mb_strlen($v['display_name']) < 2) $err = 'Vui lòng nhập họ tên.';
    elseif (!preg_match('/^[a-z0-9_.]{3,30}$/', $v['username']) || preg_match('/^[._]|[._]$/', $v['username'])) $err = 'Tên đăng nhập chỉ gồm chữ không dấu, số, dấu chấm, gạch dưới (3–30 ký tự).';
    elseif (in_array($v['username'], RESERVED_USERNAMES, true)) $err = 'Tên đăng nhập này đã được giữ chỗ.';
    elseif (!valid_email($v['email'])) $err = 'Email không hợp lệ.';
    elseif ($p = password_problem($pw)) $err = $p;
    elseif ($pw !== b('password2')) $err = 'Hai mật khẩu không khớp.';
    elseif ($v['grad_year'] && ($v['grad_year'] < 1960 || $v['grad_year'] > $year + 3)) $err = 'Năm tốt nghiệp không hợp lệ.';
    elseif ($v['user_type'] === 'alumni' && !$v['grad_year']) $err = 'Cựu học sinh vui lòng nhập năm tốt nghiệp.';
    elseif (!$v['agree']) $err = 'Bạn cần đồng ý với Nội quy cộng đồng.';
    elseif (val('SELECT 1 FROM users WHERE username = ?', [$v['username']])) $err = 'Tên đăng nhập đã có người dùng.';
    elseif (val('SELECT 1 FROM users WHERE email = ?', [$v['email']])) $err = 'Email này đã được đăng ký.';
    if ($err) register_form($v, $err);

    $verifyOn = email_verification_on();
    rate_add('register:' . Ctx::$ip);
    run('INSERT INTO users(username, email, password_hash, display_name, role, user_type, class_name, grad_year, show_in_alumni, email_verified, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?)',
        [$v['username'], $v['email'], password_hash($pw, PASSWORD_DEFAULT), $v['display_name'], 'member', $v['user_type'],
         $v['class_name'] ?: null, $v['grad_year'], $v['user_type'] === 'alumni' ? 1 : 0, $verifyOn ? 0 : 1, time()]);
    $id = last_id();
    audit($id, 'register', $v['username']);
    create_session($id);
    if ($verifyOn) {
        $u = row('SELECT * FROM users WHERE id = ?', [$id]);
        $mailErr = send_verify_code($u);
        if ($mailErr) { error_log('[mail] ' . $mailErr); redirect('/xac-minh-email', 'Tạo tài khoản thành công nhưng chưa gửi được email xác minh. Bấm “Gửi lại mã” sau ít phút.', 'error'); }
        redirect('/xac-minh-email', 'Tạo tài khoản thành công! Mã xác minh 6 số đã được gửi tới ' . $v['email'] . '.');
    }
    redirect($v['user_type'] === 'alumni' ? '/tai-khoan' : '/', 'Chào mừng ' . $v['display_name'] . ' đến với cộng đồng! 🎉');
});

// ------------------------------------------------------------------ Xác minh email
get('/xac-minh-email', function () {
    $u = require_user(false);
    if ((int)$u['email_verified'] || !email_verification_on()) redirect('/', 'Email của bạn đã được xác minh.');
    start(); ?>
<div class="container auth-wrap"><div class="card form auth-card">
  <?= auth_logo() ?>
  <h1>Xác minh email</h1>
  <p class="muted">Nhập mã 6 số đã gửi tới <strong><?= e($u['email']) ?></strong>. Không thấy email? Hãy xem thư mục <em>Thư rác / Spam</em> hoặc <em>Quảng cáo</em>.</p>
  <form method="post" action="/xac-minh-email"><?= csrf_field() ?>
    <input class="code-input" name="code" inputmode="numeric" pattern="[0-9 ]{6,7}" maxlength="7" required autocomplete="one-time-code" placeholder="••••••" autofocus>
    <button class="btn btn-block">Xác minh</button>
  </form>
  <form method="post" action="/xac-minh-email/gui-lai" class="center"><?= csrf_field() ?><button class="link-btn small">↻ Gửi lại mã</button></form>
  <p class="center small muted">Sai email? <a href="/tai-khoan">Đổi email trong Cài đặt tài khoản</a></p>
</div></div>
<?php end_render(['title' => 'Xác minh email']);
});
post('/xac-minh-email', function () {
    $u = require_user(false);
    if ((int)$u['email_verified']) redirect('/');
    if (!rate_limit('verify:' . $u['id'], 10, 900)) redirect('/xac-minh-email', 'Bạn nhập mã sai nhiều lần. Vui lòng thử lại sau ' . rate_wait('verify:' . $u['id'], 900) . '.', 'error');
    if ($err = check_code((int)$u['id'], 'verify', b('code'))) redirect('/xac-minh-email', $err, 'error');
    run('UPDATE users SET email_verified = 1 WHERE id = ?', [$u['id']]);
    audit((int)$u['id'], 'verify_email', $u['email']);
    redirect($u['user_type'] === 'alumni' ? '/tai-khoan' : '/', 'Xác minh email thành công! Chào mừng ' . $u['display_name'] . ' 🎉');
});
post('/xac-minh-email/gui-lai', function () {
    $u = require_user(false);
    if ((int)$u['email_verified']) redirect('/');
    if (!rate_limit('resend:' . $u['id'], 4, 900)) redirect('/xac-minh-email', 'Bạn đã yêu cầu gửi lại nhiều lần. Hãy kiểm tra cả mục Spam, hoặc thử lại sau ' . rate_wait('resend:' . $u['id'], 900) . '.', 'error');
    $err = send_verify_code($u);
    if ($err) { error_log('[mail] ' . $err); redirect('/xac-minh-email', 'Chưa gửi được email. Vui lòng thử lại sau hoặc liên hệ Ban quản trị.', 'error'); }
    redirect('/xac-minh-email', 'Đã gửi mã mới tới ' . $u['email'] . '.');
});

// ------------------------------------------------------------------ Đăng nhập
function login_form(string $next, string $error = '', string $login = ''): never {
    start(); ?>
<div class="container auth-wrap"><form class="card form auth-card" method="post" action="/dang-nhap">
  <?= auth_logo() ?>
  <h1>Đăng nhập</h1>
  <?= flash_box($error) ?>
  <?= csrf_field() ?><input type="hidden" name="next" value="<?= e(safe_next($next)) ?>">
  <?= field('Tên đăng nhập hoặc email', '<input name="login" required autofocus autocomplete="username" value="' . e($login) . '">') ?>
  <?= field('Mật khẩu', '<input name="password" type="password" required autocomplete="current-password">') ?>
  <button class="btn btn-block">Đăng nhập</button>
  <p class="center small"><?= mail_enabled() ? '<a href="/quen-mat-khau">Quên mật khẩu?</a>' : '<span class="muted">Quên mật khẩu? Liên hệ thầy cô chủ nhiệm hoặc Ban quản trị để được cấp lại mật khẩu tạm.</span>' ?></p>
  <p class="center small">Chưa có tài khoản? <a href="/dang-ky">Đăng ký ngay</a></p>
</form></div>
<?php end_render(['title' => 'Đăng nhập', 'status' => $error ? 400 : 200]);
}
get('/dang-nhap', function () { if (user()) redirect('/'); login_form(qs('next')); });
post('/dang-nhap', function () {
    $login = strtolower(trim_str(b('login'), 120));
    $next = safe_next(b('next'));
    if (!rate_ok('login-fail-acc:' . $login, 8, 900)) login_form($next, 'Tài khoản này nhập sai mật khẩu nhiều lần. Vui lòng thử lại sau ' . rate_wait('login-fail-acc:' . $login, 900) . (mail_enabled() ? ' hoặc dùng "Quên mật khẩu".' : ' hoặc nhờ Ban quản trị cấp lại mật khẩu.'), $login);
    if (!rate_ok('login-fail-ip:' . Ctx::$ip, 30, 900)) login_form($next, 'Có quá nhiều lần đăng nhập sai từ mạng này. Vui lòng thử lại sau ' . rate_wait('login-fail-ip:' . Ctx::$ip, 900) . '.', $login);
    if (!rate_limit('login-try:' . Ctx::$ip, 120, 900)) login_form($next, 'Bạn thao tác quá nhanh. Vui lòng thử lại sau ' . rate_wait('login-try:' . Ctx::$ip, 900) . '.', $login);
    $u = row('SELECT * FROM users WHERE username = ? OR email = ?', [$login, $login]);
    $ok = $u ? password_verify(b('password'), $u['password_hash']) : (password_verify('x', '$2y$10$abcdefghijklmnopqrstuuJ8jzv3wJYvDP0fZz3u1Tqk6oKQ3m7y') && false);
    if ($u && !$ok) audit((int)$u['id'], 'login_failed', device_label());
    if (!$u || !$ok) {
        rate_add('login-fail-acc:' . $login);
        rate_add('login-fail-ip:' . Ctx::$ip);
        login_form($next, 'Tên đăng nhập hoặc mật khẩu không đúng.', $login);
    }
    if ((int)$u['is_banned']) { audit((int)$u['id'], 'login_banned', device_label()); login_form($next, 'Tài khoản đã bị khoá' . ($u['ban_reason'] ? ': ' . $u['ban_reason'] : '.'), $login); }
    if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) run('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash(b('password'), PASSWORD_DEFAULT), $u['id']]);
    create_session((int)$u['id']);
    audit((int)$u['id'], 'login', device_label());
    run('UPDATE users SET last_seen = ? WHERE id = ?', [time(), $u['id']]);
    if (!(int)$u['email_verified'] && email_verification_on()) redirect('/xac-minh-email', 'Xin chào ' . $u['display_name'] . '! Bạn cần xác minh email để sử dụng đầy đủ tính năng.', 'info');
    redirect($next, 'Xin chào ' . $u['display_name'] . '!');
});
post('/dang-xuat', function () {
    if (user()) audit(uid(), 'logout', device_label());
    if (!empty($_COOKIE['sid'])) run('DELETE FROM sessions WHERE id = ?', [hash('sha256', (string)$_COOKIE['sid'])]);
    set_cookie('sid', '', -1);
    redirect('/', 'Bạn đã đăng xuất.');
});

// ------------------------------------------------------------------ Quên / đặt lại mật khẩu
get('/quen-mat-khau', function () {
    if (!mail_enabled()) throw new HttpError(404, 'Tính năng khôi phục mật khẩu qua email chưa được bật. Vui lòng liên hệ Ban quản trị để được cấp mật khẩu tạm.');
    start(); ?>
<div class="container auth-wrap"><form class="card form auth-card" method="post" action="/quen-mat-khau">
  <?= auth_logo() ?>
  <h1>Quên mật khẩu</h1>
  <p class="muted">Nhập email đã đăng ký. Chúng tôi sẽ gửi mã 6 số để bạn đặt mật khẩu mới.</p>
  <?= csrf_field() ?>
  <?= field('Email', '<input name="email" type="email" required autofocus autocomplete="email">') ?>
  <button class="btn btn-block">Gửi mã</button>
  <p class="center small"><a href="/dang-nhap">← Quay lại đăng nhập</a></p>
</form></div>
<?php end_render(['title' => 'Quên mật khẩu']);
});
post('/quen-mat-khau', function () {
    if (!mail_enabled()) throw new HttpError(404);
    $email = strtolower(trim_str(b('email'), 120));
    if (!rate_limit('forgot-ip:' . Ctx::$ip, 20, 3600)) redirect('/quen-mat-khau', 'Mạng này đã yêu cầu nhiều lần. Vui lòng thử lại sau ' . rate_wait('forgot-ip:' . Ctx::$ip, 3600) . '.', 'error');
    if (!rate_limit('forgot:' . $email, 5, 3600)) redirect('/quen-mat-khau', 'Email này đã được gửi mã nhiều lần. Hãy kiểm tra hộp thư (cả mục Spam) hoặc thử lại sau ' . rate_wait('forgot:' . $email, 3600) . '.', 'error');
    $u = valid_email($email) ? row('SELECT * FROM users WHERE email = ? AND is_banned = 0', [$email]) : null;
    if ($u) {
        $err = send_reset_code($u);
        if ($err) { error_log('[mail] ' . $err); redirect('/quen-mat-khau', 'Hệ thống chưa gửi được email lúc này. Vui lòng thử lại sau ít phút.', 'error'); }
        audit((int)$u['id'], 'forgot_password', null);
    }
    // Luôn trả lời giống nhau để không lộ email nào đã đăng ký
    redirect('/dat-lai-mat-khau?email=' . rawurlencode($email), 'Nếu email có trong hệ thống, mã đặt lại mật khẩu đã được gửi. Hãy kiểm tra hộp thư (kể cả Spam).', 'info');
});
get('/dat-lai-mat-khau', function () {
    if (!mail_enabled()) throw new HttpError(404);
    start(); ?>
<div class="container auth-wrap"><form class="card form auth-card" method="post" action="/dat-lai-mat-khau">
  <?= auth_logo() ?>
  <h1>Đặt mật khẩu mới</h1>
  <?= csrf_field() ?>
  <?= field('Email', '<input name="email" type="email" required value="' . e(qs('email')) . '" autocomplete="email">') ?>
  <?= field('Mã 6 số trong email', '<input class="code-input" name="code" inputmode="numeric" maxlength="7" required autocomplete="one-time-code" placeholder="••••••">') ?>
  <div class="row-2">
    <?= field('Mật khẩu mới', '<input name="password" type="password" required minlength="8" autocomplete="new-password">', 'Ít nhất 8 ký tự, có cả chữ và số') ?>
    <?= field('Nhập lại', '<input name="password2" type="password" required minlength="8" autocomplete="new-password">') ?>
  </div>
  <button class="btn btn-block">Đổi mật khẩu</button>
  <p class="center small"><a href="/quen-mat-khau">Gửi lại mã</a></p>
</form></div>
<?php end_render(['title' => 'Đặt lại mật khẩu']);
});
post('/dat-lai-mat-khau', function () {
    if (!mail_enabled()) throw new HttpError(404);
    $email = strtolower(trim_str(b('email'), 120));
    $back = '/dat-lai-mat-khau?email=' . rawurlencode($email);
    if (!rate_limit('reset-ip:' . Ctx::$ip, 30, 900)) redirect($back, 'Bạn thử quá nhiều lần. Vui lòng thử lại sau ' . rate_wait('reset-ip:' . Ctx::$ip, 900) . '.', 'error');
    $u = valid_email($email) ? row('SELECT * FROM users WHERE email = ?', [$email]) : null;
    if (!$u) redirect($back, 'Mã không hợp lệ hoặc đã hết hạn.', 'error');
    $pw = b('password');
    if ($p = password_problem($pw)) redirect($back, $p, 'error');
    if ($pw !== b('password2')) redirect($back, 'Hai mật khẩu không khớp.', 'error');
    if ($err = check_code((int)$u['id'], 'reset', b('code'))) redirect($back, $err, 'error');
    run('UPDATE users SET password_hash = ?, email_verified = 1 WHERE id = ?', [password_hash($pw, PASSWORD_DEFAULT), $u['id']]);
    run('DELETE FROM sessions WHERE user_id = ?', [$u['id']]);
    audit((int)$u['id'], 'reset_password_email', null);
    redirect('/dang-nhap', 'Đã đổi mật khẩu. Hãy đăng nhập bằng mật khẩu mới.');
});
