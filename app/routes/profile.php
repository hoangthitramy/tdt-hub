<?php
declare(strict_types=1);

get('/thanh-vien/:username', function () {
    $u = row('SELECT * FROM users WHERE username = ?', [param('username')]);
    if (!$u) throw new HttpError(404);
    $s = row("SELECT (SELECT COUNT(*) FROM posts WHERE user_id = ? AND is_hidden = 0) posts, (SELECT COUNT(*) FROM threads WHERE user_id = ? AND is_hidden = 0) threads,
      (SELECT COUNT(*) FROM replies WHERE user_id = ? AND is_hidden = 0) replies, (SELECT COUNT(*) FROM documents WHERE user_id = ? AND status = 'approved') docs", [$u['id'], $u['id'], $u['id'], $u['id']]);
    $self = uid() === (int)$u['id'];
    $tab = in_array(qs('tab'), ['gioi-thieu', 'hoat-dong'], true) ? qs('tab') : 'bai-viet';
    $base = '/thanh-vien/' . rawurlencode($u['username']);
    $posts = $x = [];
    if ($tab === 'bai-viet' && user()) {
        $before = to_int(qs('truoc'), 0);
        [$posts, $x] = feed_posts('p.user_id = ?' . (is_mod() || $self ? '' : ' AND p.is_hidden = 0') . ($before ? ' AND p.id < ?' : ''), $before ? [$u['id'], $before] : [$u['id']]);
        if (is_ajax()) { echo render_post_list($posts, $x, $base); throw new Done(); }
    }
    $info = [];
    $info[] = '👤 ' . e(user_type_label($u['user_type'])) . ($u['class_name'] ? ' · lớp ' . e($u['class_name']) : '') . ($u['grad_year'] ? ' · khoá ' . (int)$u['grad_year'] : '');
    if ($u['university']) $info[] = '🎓 Học tại ' . e($u['university']);
    if ($u['job']) $info[] = '💼 ' . e($u['job']) . ($u['workplace'] ? ' tại ' . e($u['workplace']) : '');
    if ((int)$u['is_mentor']) $info[] = '🤝 Sẵn sàng tư vấn chọn ngành, chọn trường';
    if ($u['contact'] && user()) $info[] = '📬 ' . e($u['contact']);
    $info[] = '🕒 Tham gia ' . fmt_date($u['created_at']) . ($u['last_seen'] ? ' · hoạt động ' . time_ago($u['last_seen']) : '');
    $tabLink = fn($k, $l) => '<a class="' . ($tab === $k ? 'active' : '') . '" href="' . e($base . ($k === 'bai-viet' ? '' : '?tab=' . $k)) . '">' . $l . '</a>';
    start(); ?>
<div class="container profile-wrap">
  <section class="card p0 profile-top">
    <div class="cover" <?= $u['cover'] ? 'style="background-image:url(/' . e($u['cover']) . ')"' : '' ?>>
      <?php if ($self): ?><form class="cover-edit" method="post" action="/tai-khoan/anh-bia" enctype="multipart/form-data"><?= csrf_field() ?><label class="btn btn-sm btn-ghost">📷 <?= $u['cover'] ? 'Đổi ảnh bìa' : 'Thêm ảnh bìa' ?><input type="file" name="image" accept="image/*" hidden data-autoupload></label></form><?php endif; ?>
    </div>
    <div class="profile-bar">
      <div class="profile-ava"><?= avatar($u, 'xxl') ?>
        <?php if ($self): ?><form method="post" action="/tai-khoan/anh-dai-dien" enctype="multipart/form-data"><?= csrf_field() ?><label class="ava-edit" title="Đổi ảnh đại diện">📷<input type="file" name="image" accept="image/*" hidden data-autoupload></label></form><?php endif; ?>
      </div>
      <div class="profile-name">
        <h1><?= e($u['display_name']) ?> <?= role_badge($u) ?></h1>
        <p class="muted">@<?= e($u['username']) ?> · <?= (int)$s['posts'] ?> bài viết · <?= (int)$s['threads'] ?> chủ đề · <?= (int)$s['docs'] ?> tài liệu</p>
        <?= (int)$u['is_banned'] ? '<span class="tag tag-bad">Tài khoản đã bị khoá</span>' : '' ?>
      </div>
      <div class="profile-btns">
        <?= $self ? '<a class="btn btn-sm btn-ghost" href="/tai-khoan">✎ Chỉnh sửa trang cá nhân</a>' : '' ?>
        <?= user() && !$self ? report_link('user', (int)$u['id']) : '' ?>
        <?= is_mod() ? '<a class="btn btn-sm btn-ghost" href="' . (is_admin() ? '/quan-tri/thanh-vien/' . (int)$u['id'] . '/ho-so' : '/quan-tri/thanh-vien?q=' . e(rawurlencode($u['username']))) . '">🛡️ Quản lý</a>' : '' ?>
      </div>
    </div>
    <nav class="tabs profile-tabs"><?= $tabLink('bai-viet', 'Bài viết') . $tabLink('gioi-thieu', 'Giới thiệu') . $tabLink('hoat-dong', 'Hoạt động') ?></nav>
  </section>
  <div class="profile-grid">
    <aside>
      <section class="card"><h3>Giới thiệu</h3>
        <?= $u['bio'] ? '<div class="prose center">' . format_text($u['bio']) . '</div><hr>' : ($self ? '<p class="small muted center"><a href="/tai-khoan">+ Thêm tiểu sử</a></p>' : '') ?>
        <ul class="info-list"><?php foreach ($info as $i) echo '<li>' . $i . '</li>'; ?></ul>
        <?= is_mod() ? '<p class="small muted">Email: ' . e($u['email']) . ((int)$u['email_verified'] ? ' ✅' : ' (chưa xác minh)') . '</p>' : '' ?>
      </section>
    </aside>
    <div>
    <?php if ($tab === 'bai-viet'): ?>
      <?php if (!user()): ?><div class="card center"><p>Đăng nhập để xem bài viết của <?= e($u['display_name']) ?>.</p><a class="btn" href="/dang-nhap?next=<?= e(rawurlencode($base)) ?>">Đăng nhập</a></div>
      <?php else: ?>
        <?= $self ? composer() : '' ?>
        <div class="feed-list" data-feed><?= $posts ? render_post_list($posts, $x, $base) : '<div class="card">' . empty_state($self ? 'Bạn chưa đăng bài nào.' : 'Chưa có bài viết nào.') . '</div>' ?></div>
      <?php endif; ?>
    <?php elseif ($tab === 'gioi-thieu'): ?>
      <section class="card"><h2>Giới thiệu</h2><div class="prose"><?= $u['bio'] ? format_text($u['bio']) : '<p class="muted">Chưa có tiểu sử.</p>' ?></div><ul class="info-list"><?php foreach ($info as $i) echo '<li>' . $i . '</li>'; ?></ul></section>
    <?php else:
      $threads = rows('SELECT id, title, reply_count, created_at FROM threads WHERE user_id = ? AND is_hidden = 0 ORDER BY created_at DESC LIMIT 15', [$u['id']]);
      $docs = rows("SELECT id, title, subject, downloads FROM documents WHERE user_id = ? AND status = 'approved' ORDER BY created_at DESC LIMIT 15", [$u['id']]);
      $clubs = rows("SELECT cl.slug, cl.name, cl.icon, m.role FROM club_members m JOIN clubs cl ON cl.id = m.club_id WHERE m.user_id = ? AND m.status = 'approved'", [$u['id']]); ?>
      <section class="card"><h3>💬 Chủ đề trên diễn đàn</h3><?php if ($threads): ?><ul class="thread-mini"><?php foreach ($threads as $t): ?><li><a class="title" href="/chu-de/<?= (int)$t['id'] ?>"><?= e($t['title']) ?></a><div class="small muted"><?= (int)$t['reply_count'] ?> trả lời · <?= fmt_date($t['created_at']) ?></div></li><?php endforeach; ?></ul><?php else: ?><p class="small muted">Chưa có.</p><?php endif; ?></section>
      <section class="card"><h3>📚 Tài liệu đã chia sẻ</h3><?php if ($docs): ?><ul class="thread-mini"><?php foreach ($docs as $d): ?><li><a class="title" href="/tai-lieu/<?= (int)$d['id'] ?>"><?= e($d['title']) ?></a><div class="small muted"><?= e($d['subject']) ?> · ⬇ <?= (int)$d['downloads'] ?></div></li><?php endforeach; ?></ul><?php else: ?><p class="small muted">Chưa có.</p><?php endif; ?></section>
      <section class="card"><h3>🎨 Câu lạc bộ</h3><?php if ($clubs): ?><ul class="thread-mini"><?php foreach ($clubs as $cl): ?><li><a href="/cau-lac-bo/<?= e($cl['slug']) ?>"><?= e($cl['icon'] . ' ' . $cl['name']) ?></a><?= $cl['role'] === 'leader' ? ' <span class="badge">Chủ nhiệm</span>' : '' ?></li><?php endforeach; ?></ul><?php else: ?><p class="small muted">Chưa tham gia CLB nào.</p><?php endif; ?></section>
    <?php endif; ?>
    </div>
  </div>
</div>
<?php end_render(['title' => $u['display_name'], 'wide' => true]);
});

function upload_profile_image(string $col, string $kind, string $label): never {
    $u = require_user(false);
    if (!rate_limit('img:' . $u['id'], 20, 3600)) back('/', 'Bạn đổi ảnh quá nhiều lần, vui lòng thử lại sau.', 'error');
    [$rel, $err] = save_image($_FILES['image'] ?? [], $kind);
    $back = '/thanh-vien/' . rawurlencode($u['username']);
    if ($err || !$rel) redirect($back, $err ?: 'Vui lòng chọn một ảnh.', 'error');
    $old = $u[$col];
    run("UPDATE users SET $col = ? WHERE id = ?", [$rel, $u['id']]);
    delete_media($old);
    redirect($back, "Đã cập nhật $label.");
}
post('/tai-khoan/anh-dai-dien', fn() => upload_profile_image('avatar', 'avatar', 'ảnh đại diện'));
post('/tai-khoan/anh-bia', fn() => upload_profile_image('cover', 'cover', 'ảnh bìa'));
post('/tai-khoan/xoa-anh', function () {
    $u = require_user(false);
    $col = b('loai') === 'cover' ? 'cover' : 'avatar';
    run("UPDATE users SET $col = NULL WHERE id = ?", [$u['id']]);
    delete_media($u[$col]);
    redirect('/tai-khoan', 'Đã xoá ảnh.');
});

function settings_page(string $error = ''): never {
    $u = row('SELECT * FROM users WHERE id = ?', [uid()]);
    $sessions = (int)val('SELECT COUNT(*) FROM sessions WHERE user_id = ? AND expires_at > ?', [$u['id'], time()]);
    $year = (int)date('Y');
    start(); ?>
<div class="container narrow">
  <?= page_head('⚙️ Cài đặt tài khoản', null, '<a class="btn btn-sm btn-ghost" href="/thanh-vien/' . e(rawurlencode($u['username'])) . '">Xem trang cá nhân</a>') ?>
  <?= flash_box($error) ?>
  <section class="card form photo-settings">
    <h2>Ảnh đại diện &amp; ảnh bìa</h2>
    <div class="photo-row"><?= avatar($u, 'xl') ?>
      <form method="post" action="/tai-khoan/anh-dai-dien" enctype="multipart/form-data"><?= csrf_field() ?><label class="btn btn-sm btn-ghost">📷 Đổi ảnh đại diện<input type="file" name="image" accept="image/*" hidden data-autoupload></label></form>
      <form method="post" action="/tai-khoan/anh-bia" enctype="multipart/form-data"><?= csrf_field() ?><label class="btn btn-sm btn-ghost">🖼️ Đổi ảnh bìa<input type="file" name="image" accept="image/*" hidden data-autoupload></label></form>
      <?php if ($u['avatar']): ?><form method="post" action="/tai-khoan/xoa-anh" data-confirm="Xoá ảnh đại diện?"><?= csrf_field() ?><input type="hidden" name="loai" value="avatar"><button class="link-btn small">Xoá ảnh đại diện</button></form><?php endif; ?>
    </div>
    <p class="small muted">Ảnh JPG/PNG tối đa 8 MB, được tự động thu nhỏ. Vui lòng dùng ảnh phù hợp môi trường học đường.</p>
  </section>
  <form class="card form" method="post" action="/tai-khoan"><?= csrf_field() ?>
    <h2>Thông tin cá nhân</h2>
    <div class="row-2">
      <?= field('Họ và tên', '<input name="display_name" required maxlength="60" value="' . e($u['display_name']) . '">') ?>
      <?= field('Bạn là', '<select name="user_type">' . options(USER_TYPES, $u['user_type']) . '</select>') ?>
    </div>
    <div class="row-2">
      <?= field('Lớp', '<input name="class_name" maxlength="20" value="' . e($u['class_name']) . '" placeholder="VD: 11A3">') ?>
      <?= field('Năm tốt nghiệp', '<input name="grad_year" type="number" min="1960" max="' . ($year + 3) . '" value="' . e($u['grad_year']) . '">') ?>
    </div>
    <?= field('Giới thiệu bản thân', '<textarea name="bio" rows="3" maxlength="500">' . e($u['bio']) . '</textarea>') ?>
    <h2 id="cuu-hoc-sinh">Hồ sơ cựu học sinh</h2>
    <label class="check"><input type="checkbox" name="show_in_alumni" value="1"<?= chk((bool)$u['show_in_alumni']) ?>> Hiển thị tôi trong <a href="/cuu-hoc-sinh">danh bạ cựu học sinh</a></label>
    <label class="check"><input type="checkbox" name="is_mentor" value="1"<?= chk((bool)$u['is_mentor']) ?>> Tôi sẵn sàng tư vấn (mentor) cho các em học sinh về ngành nghề, chọn trường</label>
    <div class="row-2">
      <?= field('Trường ĐH / Cao đẳng đã học', '<input name="university" maxlength="120" value="' . e($u['university']) . '">') ?>
      <?= field('Nghề nghiệp', '<input name="job" maxlength="120" value="' . e($u['job']) . '" placeholder="VD: Kỹ sư phần mềm">') ?>
    </div>
    <div class="row-2">
      <?= field('Nơi làm việc', '<input name="workplace" maxlength="120" value="' . e($u['workplace']) . '">') ?>
      <?= field('Cách liên hệ', '<input name="contact" maxlength="150" value="' . e($u['contact']) . '" placeholder="Email / Facebook / Zalo">', 'Chỉ thành viên đã đăng nhập mới xem được') ?>
    </div>
    <h2>Email thông báo</h2>
    <label class="check"><input type="checkbox" name="email_notify" value="1"<?= chk((bool)$u['email_notify']) ?>> Gửi email cho tôi khi có thông báo mới (trả lời chủ đề, tài liệu được duyệt, CLB…)</label>
    <div class="form-actions"><button class="btn">Lưu hồ sơ</button></div>
  </form>

  <form class="card form" method="post" action="/tai-khoan/mat-khau"><?= csrf_field() ?>
    <h2>Đổi mật khẩu &amp; email</h2>
    <?= field('Email', '<input name="email" type="email" required maxlength="120" value="' . e($u['email']) . '">', (int)$u['email_verified'] ? 'Đã xác minh ✅ – đổi email sẽ cần xác minh lại' : 'Chưa xác minh') ?>
    <?= field('Mật khẩu hiện tại *', '<input name="current" type="password" required autocomplete="current-password">') ?>
    <div class="row-2">
      <?= field('Mật khẩu mới', '<input name="password" type="password" autocomplete="new-password" minlength="8">', 'Để trống nếu chỉ đổi email') ?>
      <?= field('Nhập lại mật khẩu mới', '<input name="password2" type="password" autocomplete="new-password">') ?>
    </div>
    <div class="form-actions"><button class="btn">Cập nhật</button></div>
  </form>

  <form class="card form" method="post" action="/tai-khoan/dang-xuat-tat-ca"><?= csrf_field() ?>
    <h2>Phiên đăng nhập</h2>
    <p class="small muted">Bạn đang đăng nhập trên <?= $sessions ?> thiết bị/trình duyệt.</p>
    <button class="btn btn-ghost btn-sm">Đăng xuất khỏi tất cả thiết bị khác</button>
  </form>
</div>
<?php end_render(['title' => 'Cài đặt tài khoản', 'status' => $error ? 400 : 200]);
}

get('/tai-khoan', function () { require_user(false); settings_page(); });
post('/tai-khoan', function () {
    $u = require_user(false);
    $name = preg_replace('/\s+/u', ' ', trim_str(b('display_name'), 60));
    if (mb_strlen($name) < 2) settings_page('Vui lòng nhập họ tên.');
    $gy = to_int(b('grad_year'), 0) ?: null;
    if ($gy && ($gy < 1960 || $gy > (int)date('Y') + 3)) settings_page('Năm tốt nghiệp không hợp lệ.');
    $type = isset(USER_TYPES[b('user_type')]) ? b('user_type') : $u['user_type'];
    $bio = trim_str(b('bio'), 500);
    if (find_banned($name . ' ' . $bio)) settings_page('Họ tên hoặc giới thiệu có từ ngữ không phù hợp.');
    run('UPDATE users SET display_name=?, user_type=?, class_name=?, grad_year=?, bio=?, show_in_alumni=?, is_mentor=?, university=?, job=?, workplace=?, contact=?, email_notify=? WHERE id=?', [
        $name, $type, mb_strtoupper(trim_str(b('class_name'), 20)) ?: null, $gy, $bio ?: null,
        b('show_in_alumni') === '1' ? 1 : 0, b('is_mentor') === '1' ? 1 : 0,
        trim_str(b('university'), 120) ?: null, trim_str(b('job'), 120) ?: null, trim_str(b('workplace'), 120) ?: null, trim_str(b('contact'), 150) ?: null,
        b('email_notify') === '1' ? 1 : 0, $u['id']]);
    redirect('/tai-khoan', 'Đã lưu hồ sơ.');
});
post('/tai-khoan/mat-khau', function () {
    $u = require_user(false);
    if (!rate_limit('pwchange:' . $u['id'], 8, 900)) settings_page('Bạn thử quá nhiều lần. Vui lòng chờ 15 phút.');
    if (!password_verify(b('current'), $u['password_hash'])) settings_page('Mật khẩu hiện tại không đúng.');
    $email = strtolower(trim_str(b('email'), 120));
    if (!valid_email($email)) settings_page('Email không hợp lệ.');
    $emailChanged = $email !== strtolower($u['email']);
    if ($emailChanged && val('SELECT 1 FROM users WHERE email = ? AND id != ?', [$email, $u['id']])) settings_page('Email đã được dùng bởi tài khoản khác.');
    $pw = b('password');
    if ($pw !== '') {
        if ($p = password_problem($pw)) settings_page($p);
        if ($pw !== b('password2')) settings_page('Hai mật khẩu mới không khớp.');
        run('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($pw, PASSWORD_DEFAULT), $u['id']]);
        run('DELETE FROM sessions WHERE user_id = ? AND id != ?', [$u['id'], hash('sha256', (string)($_COOKIE['sid'] ?? ''))]);
    }
    if ($emailChanged) {
        $verifyOn = email_verification_on();
        run('UPDATE users SET email = ?, email_verified = ? WHERE id = ?', [$email, $verifyOn ? 0 : 1, $u['id']]);
        audit((int)$u['id'], 'change_email', $u['email'] . ' → ' . $email);
        if ($verifyOn) {
            $fresh = row('SELECT * FROM users WHERE id = ?', [$u['id']]);
            $err = send_verify_code($fresh);
            redirect('/xac-minh-email', $err ? 'Đã đổi email nhưng chưa gửi được mã xác minh. Bấm “Gửi lại mã”.' : 'Đã đổi email. Mã xác minh đã được gửi tới ' . $email . '.', $err ? 'error' : 'success');
        }
    }
    redirect('/tai-khoan', $pw !== '' ? 'Đã đổi mật khẩu. Các thiết bị khác đã bị đăng xuất.' : ($emailChanged ? 'Đã cập nhật email.' : 'Không có thay đổi.'));
});
post('/tai-khoan/dang-xuat-tat-ca', function () {
    $u = require_user(false);
    run('DELETE FROM sessions WHERE user_id = ? AND id != ?', [$u['id'], hash('sha256', (string)($_COOKIE['sid'] ?? ''))]);
    redirect('/tai-khoan', 'Đã đăng xuất khỏi các thiết bị khác.');
});
