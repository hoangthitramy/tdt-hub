<?php
declare(strict_types=1);

function admin_counts(): array {
    return row("SELECT (SELECT COUNT(*) FROM confessions WHERE status='pending') conf, (SELECT COUNT(*) FROM confessions WHERE status='pending' AND is_sensitive=1) sens,
      (SELECT COUNT(*) FROM documents WHERE status='pending') docs, (SELECT COUNT(*) FROM reports WHERE status='open') reports");
}
function admin_page(string $title, string $section, string $body): never {
    $n = admin_counts();
    $item = function ($href, $key, $label, $badge = 0, $adminOnly = false) use ($section) {
        if ($adminOnly && !is_admin()) return '';
        return '<a href="' . $href . '" class="' . ($section === $key ? 'active' : '') . '">' . e(strip_lead_emoji($label)) . ($badge ? '<span class="count-badge">' . (int)$badge . '</span>' : '') . '</a>';
    };
    $mailWarn = is_admin() && !mail_enabled() ? '<span class="count-badge">!</span>' : '';
    render('<div class="container admin"><aside class="admin-nav card"><strong class="admin-title">Quản trị</strong>'
        . $item('/quan-tri', 'dash', '📊 Tổng quan')
        . $item('/quan-tri/confession', 'conf', '💌 Duyệt confession', $n['conf'])
        . $item('/quan-tri/tai-lieu', 'docs', '📚 Duyệt tài liệu', $n['docs'])
        . $item('/quan-tri/bao-cao', 'reports', '⚑ Báo cáo vi phạm', $n['reports'])
        . $item('/quan-tri/thanh-vien', 'users', '👥 Thành viên')
        . $item('/quan-tri/tin-tuc', 'news', '📢 Tin tức & Sự kiện')
        . $item('/quan-tri/cau-lac-bo', 'clubs', '🎨 Câu lạc bộ')
        . $item('/quan-tri/chuyen-muc', 'cats', '🗂 Chuyên mục diễn đàn', 0, true)
        . (is_admin() ? '<a href="/quan-tri/email" class="' . ($section === 'mail' ? 'active' : '') . '">Email (Gmail)' . $mailWarn . '</a>' : '')
        . $item('/quan-tri/cai-dat', 'settings', '🔧 Cài đặt chung', 0, true)
        . $item('/quan-tri/nhat-ky', 'log', '📜 Nhật ký & Sao lưu', 0, true)
        . '</aside><section class="admin-main">' . $body . '</section></div>', ['title' => "$title · Quản trị"]);
}
function cprefix(): string { return setting('confession_prefix'); }

// =========================================================== Tổng quan
get('/quan-tri', function () {
    require_mod();
    $n = admin_counts();
    $s = row("SELECT (SELECT COUNT(*) FROM users) users, (SELECT COUNT(*) FROM users WHERE created_at > ?) new_users, (SELECT COUNT(*) FROM threads) threads, (SELECT COUNT(*) FROM replies) replies,
      (SELECT COUNT(*) FROM documents WHERE status='approved') docs, (SELECT COALESCE(SUM(downloads),0) FROM documents) downloads,
      (SELECT COUNT(*) FROM confessions WHERE status='approved') confs, (SELECT COUNT(*) FROM users WHERE last_seen > ?) active,
      (SELECT COUNT(*) FROM posts) posts, (SELECT COUNT(*) FROM post_comments) pcomments", [time() - 7 * 86400, time() - 86400]);
    $recent = rows('SELECT id, username, display_name, role, user_type, grad_year, class_name, avatar, created_at FROM users ORDER BY created_at DESC LIMIT 8');
    $daily = rows("SELECT DATE(FROM_UNIXTIME(created_at)) d, COUNT(*) n FROM threads WHERE created_at > ? GROUP BY d ORDER BY d", [time() - 14 * 86400]);
    $max = max(1, ...array_map(fn($x) => (int)$x['n'], $daily ?: [['n' => 1]]));
    start(); ?>
<h1>Tổng quan</h1>
<?php if (is_admin() && !mail_enabled()): ?><div class="flash flash-info">📧 Chưa bật gửi email. <a href="/quan-tri/email"><strong>Thêm Gmail</strong></a> để gửi mã xác minh tài khoản, mã quên mật khẩu và thông báo cho thành viên.</div><?php endif; ?>
<?php $lastBk = (int)setting('last_backup_at');
if (is_admin() && ($lastBk === 0 || time() - $lastBk > 7 * 86400)): ?><div class="flash flash-info">💾 <?= $lastBk ? 'Đã ' . (int)floor((time() - $lastBk) / 86400) . ' ngày chưa sao lưu dữ liệu.' : 'Chưa có bản sao lưu dữ liệu nào.' ?> Hosting miễn phí có thể mất dữ liệu bất cứ lúc nào – <a href="/quan-tri/nhat-ky"><strong>tải bản sao lưu</strong></a> mỗi tuần và cất vào Google Drive.</div><?php endif; ?>
<?php if ($n['sens']): ?><div class="flash flash-error">⚠️ Có <strong><?= (int)$n['sens'] ?></strong> confession nhạy cảm (có thể liên quan đến khủng hoảng tâm lý / bắt nạt) đang chờ. Vui lòng xem ngay và phối hợp với GVCN/tư vấn học đường nếu cần. <a href="/quan-tri/confession">Xem →</a></div><?php endif; ?>
<div class="todo-grid">
  <a class="card todo <?= $n['conf'] ? 'hot' : '' ?>" href="/quan-tri/confession"><strong><?= (int)$n['conf'] ?></strong><span>confession chờ duyệt</span></a>
  <a class="card todo <?= $n['docs'] ? 'hot' : '' ?>" href="/quan-tri/tai-lieu"><strong><?= (int)$n['docs'] ?></strong><span>tài liệu chờ duyệt</span></a>
  <a class="card todo <?= $n['reports'] ? 'hot' : '' ?>" href="/quan-tri/bao-cao"><strong><?= (int)$n['reports'] ?></strong><span>báo cáo vi phạm</span></a>
</div>
<div class="stat-grid">
  <div class="card stat"><strong><?= (int)$s['users'] ?></strong><span>thành viên (+<?= (int)$s['new_users'] ?> tuần này)</span></div>
  <div class="card stat"><strong><?= (int)$s['active'] ?></strong><span>hoạt động 24h qua</span></div>
  <div class="card stat"><strong><?= (int)$s['threads'] ?></strong><span>chủ đề · <?= (int)$s['replies'] ?> trả lời</span></div>
  <div class="card stat"><strong><?= (int)$s['docs'] ?></strong><span>tài liệu · <?= (int)$s['downloads'] ?> lượt tải</span></div>
  <div class="card stat"><strong><?= (int)$s['confs'] ?></strong><span>confession đã đăng</span></div>
  <div class="card stat"><strong><?= (int)$s['posts'] ?></strong><span>bài viết bảng tin · <?= (int)$s['pcomments'] ?> bình luận</span></div>
</div>
<div class="grid-2">
  <section class="card"><h3>Chủ đề mới 14 ngày qua</h3>
    <?php if ($daily): ?><div class="bars"><?php foreach ($daily as $x): ?><div class="bar" title="<?= e($x['d']) ?>: <?= (int)$x['n'] ?>"><span style="height:<?= round((int)$x['n'] / $max * 100) ?>%"></span><small><?= e(substr((string)$x['d'], 8)) ?></small></div><?php endforeach; ?></div>
    <?php else: ?><p class="muted small">Chưa có dữ liệu.</p><?php endif; ?>
  </section>
  <section class="card"><h3>Thành viên mới</h3><ul class="user-list"><?php foreach ($recent as $u): ?><li><?= user_link($u, true) ?> <small class="muted"><?= e(user_type_label($u['user_type'])) ?><?= $u['class_name'] ? ' · ' . e($u['class_name']) : '' ?> · <?= time_tag($u['created_at']) ?></small></li><?php endforeach; ?></ul></section>
</div>
<?php admin_page('Tổng quan', 'dash', (string)ob_get_clean());
});

// =========================================================== Confession
get('/quan-tri/confession', function () {
    require_mod();
    $tt = in_array(qs('tt'), ['pending', 'approved', 'rejected'], true) ? qs('tt') : 'pending';
    $pg = paginate((int)val('SELECT COUNT(*) FROM confessions WHERE status = ?', [$tt]), 20);
    $order = $tt === 'pending' ? 'cf.is_sensitive DESC, cf.created_at ASC' : 'COALESCE(cf.approved_at, cf.created_at) DESC';
    $list = rows("SELECT cf.*, u.username a_username FROM confessions cf LEFT JOIN users u ON u.id = cf.author_id WHERE cf.status = ? ORDER BY $order LIMIT ? OFFSET ?", [$tt, $pg['limit'], $pg['offset']]);
    $tab = fn($k, $l) => '<a class="' . ($tt === $k ? 'active' : '') . '" href="/quan-tri/confession?tt=' . $k . '">' . $l . '</a>';
    start(); ?>
<h1>💌 Duyệt confession</h1>
<div class="tabs"><?= $tab('pending', 'Chờ duyệt') . $tab('approved', 'Đã đăng') . $tab('rejected', 'Đã từ chối') ?></div>
<p class="small muted">Gợi ý: có thể chỉnh sửa nội dung trước khi duyệt (che tên người thật, số điện thoại…). <?= is_admin() ? 'Bạn là QTV nên thấy được người gửi – tuyệt đối giữ bí mật.' : 'Danh tính người gửi chỉ Quản trị viên thấy.' ?></p>
<?php if ($list): foreach ($list as $f): ?>
<form class="card conf-review <?= $f['is_sensitive'] ? 'sensitive' : '' ?>" method="post" action="/quan-tri/confession/<?= (int)$f['id'] ?>"><?= csrf_field() ?>
  <div class="small muted"><?= $f['number'] ? '<a href="/confession/' . (int)$f['number'] . '">#' . e(cprefix() . $f['number']) . '</a> · ' : '' ?>Gửi <?= fmt_datetime($f['created_at']) ?> · Chủ đề: <strong><?= e($f['tag']) ?></strong>
    <?= is_admin() ? ' · Người gửi: ' . ($f['a_username'] ? '<a href="/thanh-vien/' . e(rawurlencode($f['a_username'])) . '">@' . e($f['a_username']) . '</a>' : 'Khách (chưa đăng nhập)') : '' ?></div>
  <?= $f['flagged_words'] ? '<div class="flash flash-error small">⚠️ ' . e($f['flagged_words']) . '</div>' : '' ?>
  <?= $f['contact_note'] ? (is_admin() ? '<div class="flash flash-info small">📬 Người gửi muốn được hỗ trợ: <strong>' . e($f['contact_note']) . '</strong></div>' : '<div class="flash flash-info small">📬 Người gửi có để lại liên hệ (chỉ QTV xem được).</div>') : '' ?>
  <?= $tt === 'pending' ? '<textarea name="body" rows="' . min(14, max(4, (int)ceil(mb_strlen($f['body']) / 90))) . '" maxlength="5000">' . e($f['body']) . '</textarea>' : '<div class="prose">' . format_text($f['body']) . '</div>' ?>
  <?= $f['reject_reason'] ? '<p class="small text-bad">Lý do từ chối: ' . e($f['reject_reason']) . '</p>' : '' ?>
  <div class="form-actions">
    <?= $tt !== 'approved' ? '<button name="action" value="approve" class="btn btn-sm btn-ok">✔ Duyệt &amp; đăng</button>' : '<button name="action" value="unpublish" class="btn btn-sm btn-ghost">Gỡ xuống</button>' ?>
    <?php if ($tt === 'pending'): ?><select name="reason" class="input-sm"><?= options(['Vi phạm nội quy', 'Nêu tên/thông tin cá nhân người khác', 'Xúc phạm / bắt nạt', 'Nội dung không phù hợp', 'Trùng lặp / spam', 'Nội dung quá ngắn, khó hiểu'], '') ?></select>
      <button name="action" value="reject" class="btn btn-sm btn-danger">✖ Từ chối</button><?php endif; ?>
    <?= is_admin() ? '<button name="action" value="delete" class="btn btn-sm btn-ghost" data-confirm-click="Xoá vĩnh viễn confession này?">🗑 Xoá hẳn</button>' : '' ?>
  </div>
</form>
<?php endforeach; else: echo empty_state('Không có confession nào ở mục này. 🎉'); endif; ?>
<?= pager($pg) ?>
<?php admin_page('Duyệt confession', 'conf', (string)ob_get_clean());
});
post('/quan-tri/confession/:id', function () {
    require_mod();
    $f = row('SELECT * FROM confessions WHERE id = ?', [to_int(param('id'))]);
    if (!$f) throw new HttpError(404);
    $a = b('action');
    switch ($a) {
        case 'approve':
            $body = trim_str(b('body'), 5000) ?: $f['body'];
            $num = tx(function () use ($f, $body) {
                $n = $f['number'] ?: ((int)val('SELECT COALESCE(MAX(number), 0) FROM confessions FOR UPDATE') + 1);
                run("UPDATE confessions SET status='approved', body=?, number=?, approved_at=?, reviewed_by=?, reject_reason=NULL WHERE id=?", [$body, $n, time(), uid(), $f['id']]);
                return (int)$n;
            });
            if ($f['author_id']) notify((int)$f['author_id'], 'Confession của bạn đã được đăng: #' . cprefix() . $num, '/confession/' . $num);
            audit(uid(), 'approve_confession', '#' . $num);
            back('/quan-tri/confession', 'Đã đăng #' . cprefix() . $num . '.');
        case 'reject':
            run("UPDATE confessions SET status='rejected', reject_reason=?, reviewed_by=? WHERE id=?", [trim_str(b('reason'), 200) ?: 'Vi phạm nội quy', uid(), $f['id']]);
            if ($f['author_id']) notify((int)$f['author_id'], 'Một confession bạn gửi chưa được duyệt. Xem lý do bằng mã tra cứu.', '/confession/tra-cuu');
            audit(uid(), 'reject_confession', 'id ' . $f['id']);
            back('/quan-tri/confession', 'Đã từ chối.');
        case 'unpublish':
            run("UPDATE confessions SET status='rejected', reject_reason='Đã gỡ bởi Ban quản trị', reviewed_by=? WHERE id=?", [uid(), $f['id']]);
            audit(uid(), 'unpublish_confession', '#' . $f['number']);
            back('/quan-tri/confession', 'Đã gỡ confession.');
        case 'delete':
            require_admin();
            run('DELETE FROM confessions WHERE id = ?', [$f['id']]);
            run("DELETE FROM likes WHERE target_type='confession' AND target_id = ?", [$f['id']]);
            audit(uid(), 'delete_confession', 'id ' . $f['id'] . ' #' . ($f['number'] ?? ''));
            back('/quan-tri/confession', 'Đã xoá vĩnh viễn.');
    }
    throw new HttpError(400);
});

// =========================================================== Tài liệu
get('/quan-tri/tai-lieu', function () {
    require_mod();
    $tt = in_array(qs('tt'), ['pending', 'approved', 'rejected'], true) ? qs('tt') : 'pending';
    $pg = paginate((int)val('SELECT COUNT(*) FROM documents WHERE status = ?', [$tt]), 25);
    $list = rows('SELECT d.*, ' . user_cols('u') . ' FROM documents d LEFT JOIN users u ON u.id = d.user_id WHERE d.status = ? ORDER BY d.created_at ' . ($tt === 'pending' ? 'ASC' : 'DESC') . ' LIMIT ? OFFSET ?', [$tt, $pg['limit'], $pg['offset']]);
    $tab = fn($k, $l) => '<a class="' . ($tt === $k ? 'active' : '') . '" href="/quan-tri/tai-lieu?tt=' . $k . '">' . $l . '</a>';
    start(); ?>
<h1>📚 Duyệt tài liệu</h1>
<div class="tabs"><?= $tab('pending', 'Chờ duyệt') . $tab('approved', 'Đã duyệt') . $tab('rejected', 'Đã từ chối') ?></div>
<p class="small muted">Trước khi duyệt: mở xem tệp, kiểm tra đúng môn/khối, không vi phạm bản quyền (sách bán thương mại, tài liệu khoá học trả phí…), không chứa quảng cáo.</p>
<div class="card p0"><?php if ($list): ?><table class="table"><thead><tr><th>Tài liệu</th><th class="hide-sm">Người gửi</th><th>Thao tác</th></tr></thead><tbody>
<?php foreach ($list as $d): ?><tr><td><a href="/tai-lieu/<?= (int)$d['id'] ?>" target="_blank"><?= e($d['title']) ?></a> <?= status_tag($d['status']) ?>
    <div class="small muted"><?= e($d['subject'] . ' · ' . $d['grade'] . ' · ' . $d['doc_type'] . ' · ' . ($d['file_name'] ?: 'Liên kết ngoài')) ?> · <?= fmt_date($d['created_at']) ?></div>
    <?= $d['external_url'] ? '<div class="small">🔗 ' . e($d['external_url']) . '</div>' : '' ?><?= $d['reject_reason'] ? '<div class="small text-bad">' . e($d['reject_reason']) . '</div>' : '' ?></td>
  <td class="hide-sm"><?= user_link(pick_user($d)) ?></td>
  <td><form method="post" action="/quan-tri/tai-lieu/<?= (int)$d['id'] ?>" class="stack"><?= csrf_field() ?>
    <?= $d['status'] !== 'approved' ? '<button name="action" value="approve" class="btn btn-xs btn-ok">✔ Duyệt</button>' : '' ?>
    <?= $d['status'] !== 'rejected' ? '<input name="reason" class="input-xs" placeholder="Lý do từ chối"><button name="action" value="reject" class="btn btn-xs btn-danger">✖ Từ chối</button>' : '' ?>
  </form></td></tr><?php endforeach; ?>
</tbody></table><?php else: echo empty_state('Không có tài liệu nào ở mục này.'); endif; ?></div>
<?= pager($pg) ?>
<?php admin_page('Duyệt tài liệu', 'docs', (string)ob_get_clean());
});
post('/quan-tri/tai-lieu/:id', function () {
    require_mod();
    $d = row('SELECT * FROM documents WHERE id = ?', [to_int(param('id'))]);
    if (!$d) throw new HttpError(404);
    $a = b('action');
    $owner = $d['user_id'] ? (int)$d['user_id'] : null;
    if ($a === 'approve') {
        run("UPDATE documents SET status='approved', reject_reason=NULL, reviewed_by=?, reviewed_at=? WHERE id=?", [uid(), time(), $d['id']]);
        notify($owner, '✅ Tài liệu “' . excerpt($d['title'], 60) . '” đã được duyệt. Cảm ơn bạn đã chia sẻ!', '/tai-lieu/' . $d['id']);
    } elseif ($a === 'reject') {
        $reason = trim_str(b('reason'), 200) ?: 'Không phù hợp tiêu chí kho tài liệu';
        run("UPDATE documents SET status='rejected', reject_reason=?, reviewed_by=?, reviewed_at=? WHERE id=?", [$reason, uid(), time(), $d['id']]);
        notify($owner, 'Tài liệu “' . excerpt($d['title'], 60) . '” chưa được duyệt: ' . $reason, '/tai-lieu/cua-toi');
    } else throw new HttpError(400);
    audit(uid(), $a . '_document', '#' . $d['id'] . ' ' . $d['title']);
    back('/quan-tri/tai-lieu', $a === 'approve' ? 'Đã duyệt tài liệu.' : 'Đã từ chối tài liệu.');
});

// =========================================================== Báo cáo
function report_target(array $rp): ?array {
    $id = (int)$rp['target_id'];
    switch ($rp['target_type']) {
        case 'thread': $t = row('SELECT id, title, body, user_id, is_hidden FROM threads WHERE id = ?', [$id]); return $t ? ['link' => '/chu-de/' . $t['id'], 'text' => $t['title'] . ' – ' . excerpt($t['body'], 150), 'user_id' => $t['user_id'], 'hidden' => (bool)$t['is_hidden']] : null;
        case 'reply': $x = row('SELECT id, thread_id, body, user_id, is_hidden FROM replies WHERE id = ?', [$id]); return $x ? ['link' => '/chu-de/' . $x['thread_id'] . '#tl-' . $x['id'], 'text' => excerpt($x['body'], 200), 'user_id' => $x['user_id'], 'hidden' => (bool)$x['is_hidden']] : null;
        case 'document': $x = row('SELECT id, title, user_id, status FROM documents WHERE id = ?', [$id]); return $x ? ['link' => '/tai-lieu/' . $x['id'], 'text' => $x['title'], 'user_id' => $x['user_id'], 'hidden' => $x['status'] !== 'approved'] : null;
        case 'confession': $x = row('SELECT id, number, body, author_id, status FROM confessions WHERE id = ?', [$id]); return $x ? ['link' => '/confession/' . $x['number'], 'text' => excerpt($x['body'], 200), 'user_id' => $x['author_id'], 'hidden' => $x['status'] !== 'approved', 'anon' => true] : null;
        case 'comment': $x = row('SELECT cc.id, cc.body, cc.user_id, cc.is_hidden, cf.number FROM confession_comments cc JOIN confessions cf ON cf.id = cc.confession_id WHERE cc.id = ?', [$id]); return $x ? ['link' => '/confession/' . $x['number'] . '#bl-' . $x['id'], 'text' => excerpt($x['body'], 200), 'user_id' => $x['user_id'], 'hidden' => (bool)$x['is_hidden']] : null;
        case 'post': $x = row('SELECT id, body, user_id, is_hidden FROM posts WHERE id = ?', [$id]); return $x ? ['link' => '/bai-viet/' . $x['id'], 'text' => excerpt($x['body'], 200) ?: '(bài viết chỉ có ảnh)', 'user_id' => $x['user_id'], 'hidden' => (bool)$x['is_hidden']] : null;
        case 'pcomment': $x = row('SELECT id, post_id, body, user_id, is_hidden FROM post_comments WHERE id = ?', [$id]); return $x ? ['link' => '/bai-viet/' . $x['post_id'] . '#bl-' . $x['id'], 'text' => excerpt($x['body'], 200), 'user_id' => $x['user_id'], 'hidden' => (bool)$x['is_hidden']] : null;
        case 'user': $x = row('SELECT id, username, display_name FROM users WHERE id = ?', [$id]); return $x ? ['link' => '/thanh-vien/' . rawurlencode($x['username']), 'text' => $x['display_name'], 'user_id' => $x['id'], 'hidden' => false] : null;
    }
    return null;
}
get('/quan-tri/bao-cao', function () {
    require_mod();
    $tt = qs('tt') === 'resolved' ? 'resolved' : 'open';
    $list = rows('SELECT rp.*, u.username r_username FROM reports rp LEFT JOIN users u ON u.id = rp.reporter_id WHERE rp.status = ? ORDER BY rp.created_at DESC LIMIT 100', [$tt]);
    start(); ?>
<h1>⚑ Báo cáo vi phạm</h1>
<div class="tabs"><a class="<?= $tt === 'open' ? 'active' : '' ?>" href="/quan-tri/bao-cao">Đang mở</a><a class="<?= $tt === 'resolved' ? 'active' : '' ?>" href="/quan-tri/bao-cao?tt=resolved">Đã xử lý</a></div>
<?php if (!$list) echo empty_state('Không có báo cáo nào.'); ?>
<?php foreach ($list as $rp): $t = report_target($rp);
  $owner = $t && $t['user_id'] ? row('SELECT id, username, display_name, is_banned, role, user_type, grad_year FROM users WHERE id = ?', [$t['user_id']]) : null;
  $showOwner = $owner && (empty($t['anon']) || is_admin()); ?>
<div class="card report">
  <div class="small muted"><?= e($rp['target_type']) ?> #<?= (int)$rp['target_id'] ?> · báo cáo bởi <?= $rp['r_username'] ? '<a href="/thanh-vien/' . e(rawurlencode($rp['r_username'])) . '">@' . e($rp['r_username']) . '</a>' : '—' ?> · <?= time_tag($rp['created_at']) ?></div>
  <p><strong>Lý do:</strong> <?= e($rp['reason']) ?></p>
  <?= $t ? '<blockquote><a href="' . e($t['link']) . '" target="_blank">' . e($t['text']) . '</a>' . ($t['hidden'] ? ' <span class="tag tag-bad">đã ẩn</span>' : '') . '</blockquote>' : '<p class="muted">Nội dung đã bị xoá.</p>' ?>
  <?= $showOwner ? '<p class="small">Tác giả: ' . user_link($owner) . ((int)$owner['is_banned'] ? ' <span class="tag tag-bad">đã khoá</span>' : '') . '</p>' : '' ?>
  <?php if ($tt === 'open'): ?><form method="post" action="/quan-tri/bao-cao/<?= (int)$rp['id'] ?>" class="form-actions"><?= csrf_field() ?>
    <?= $t && !$t['hidden'] && $rp['target_type'] !== 'user' ? '<button name="action" value="hide" class="btn btn-xs btn-danger">Ẩn / gỡ nội dung</button>' : '' ?>
    <?= $showOwner && !(int)$owner['is_banned'] && $owner['role'] === 'member' ? '<input name="ban_reason" class="input-xs" placeholder="Lý do khoá"><button name="action" value="ban" class="btn btn-xs btn-danger">Khoá tài khoản tác giả</button>' : '' ?>
    <button name="action" value="dismiss" class="btn btn-xs btn-ghost">Bỏ qua (không vi phạm)</button>
  </form><?php endif; ?>
</div>
<?php endforeach; ?>
<?php admin_page('Báo cáo vi phạm', 'reports', (string)ob_get_clean());
});
post('/quan-tri/bao-cao/:id', function () {
    require_mod();
    $rp = row('SELECT * FROM reports WHERE id = ?', [to_int(param('id'))]);
    if (!$rp) throw new HttpError(404);
    $a = b('action');
    $t = report_target($rp);
    $id = (int)$rp['target_id'];
    if ($a === 'hide' && $t) {
        tx(function () use ($rp, $id) {
            switch ($rp['target_type']) {
                case 'thread': run('UPDATE threads SET is_hidden = 1 WHERE id = ?', [$id]); break;
                case 'reply': if (run('UPDATE replies SET is_hidden = 1 WHERE id = ? AND is_hidden = 0', [$id])) run('UPDATE threads SET reply_count = GREATEST(0, CAST(reply_count AS SIGNED) - 1) WHERE id = (SELECT thread_id FROM replies WHERE id = ?)', [$id]); break;
                case 'document': run("UPDATE documents SET status='rejected', reject_reason='Gỡ do bị báo cáo vi phạm' WHERE id = ?", [$id]); break;
                case 'confession': run("UPDATE confessions SET status='rejected', reject_reason='Gỡ do bị báo cáo vi phạm' WHERE id = ?", [$id]); break;
                case 'post': run('UPDATE posts SET is_hidden = 1 WHERE id = ?', [$id]); break;
                case 'pcomment': if (run('UPDATE post_comments SET is_hidden = 1 WHERE id = ? AND is_hidden = 0', [$id])) run('UPDATE posts SET comment_count = GREATEST(0, CAST(comment_count AS SIGNED) - 1) WHERE id = (SELECT post_id FROM post_comments WHERE id = ?)', [$id]); break;
                case 'comment': if (run('UPDATE confession_comments SET is_hidden = 1 WHERE id = ? AND is_hidden = 0', [$id])) run('UPDATE confessions SET comment_count = GREATEST(0, CAST(comment_count AS SIGNED) - 1) WHERE id = (SELECT confession_id FROM confession_comments WHERE id = ?)', [$id]); break;
            }
        });
        if ($t['user_id'] && empty($t['anon'])) notify((int)$t['user_id'], 'Một nội dung của bạn đã bị gỡ do vi phạm nội quy cộng đồng.', '/noi-quy');
    } elseif ($a === 'ban' && $t && $t['user_id']) {
        $owner = row('SELECT * FROM users WHERE id = ?', [$t['user_id']]);
        if ($owner && $owner['role'] === 'member' && (empty($t['anon']) || is_admin())) {
            run('UPDATE users SET is_banned = 1, ban_reason = ? WHERE id = ?', [trim_str(b('ban_reason'), 200) ?: 'Vi phạm nội quy', $owner['id']]);
            run('DELETE FROM sessions WHERE user_id = ?', [$owner['id']]);
        }
    } elseif ($a !== 'dismiss') throw new HttpError(400);
    run("UPDATE reports SET status='resolved', resolved_by=?, resolved_at=? WHERE target_type = ? AND target_id = ? AND status='open'", [uid(), time(), $rp['target_type'], $id]);
    audit(uid(), 'report_' . $a, $rp['target_type'] . ' #' . $id);
    redirect('/quan-tri/bao-cao', 'Đã xử lý báo cáo.');
});

// =========================================================== Thành viên
get('/quan-tri/thanh-vien', function () {
    require_mod();
    $q = mb_substr(qs('q'), 0, 80);
    $role = qs('vai-tro');
    $where = []; $p = [];
    if ($q !== '') { $l = like_escape($q); $where[] = '(username LIKE ? OR display_name LIKE ? OR email LIKE ? OR class_name LIKE ?)'; array_push($p, $l, $l, $l, $l); }
    if (isset(ROLES[$role])) { $where[] = 'role = ?'; $p[] = $role; }
    if ($role === 'banned') $where[] = 'is_banned = 1';
    if ($role === 'unverified') $where[] = 'email_verified = 0';
    $W = $where ? 'WHERE ' . implode(' AND ', $where) : '';
    $total = (int)val("SELECT COUNT(*) FROM users $W", $p);
    $pg = paginate($total, 30);
    $users = rows("SELECT * FROM users $W ORDER BY created_at DESC LIMIT ? OFFSET ?", array_merge($p, [$pg['limit'], $pg['offset']]));
    start(); ?>
<h1>👥 Thành viên (<?= $total ?>)</h1>
<form class="card filter-bar" method="get"><input type="search" name="q" value="<?= e($q) ?>" placeholder="Tên, tên đăng nhập, email, lớp…">
  <select name="vai-tro" data-autosubmit><?= options(['' => 'Tất cả'] + ROLES + ['banned' => 'Đang bị khoá', 'unverified' => 'Chưa xác minh email'], $role) ?></select><button class="btn btn-sm">Lọc</button></form>
<div class="card p0"><table class="table"><thead><tr><th>Thành viên</th><th class="hide-sm">Thông tin</th><th>Quản lý</th></tr></thead><tbody>
<?php foreach ($users as $u): ?><tr class="<?= $u['is_banned'] ? 'is-hidden' : '' ?>"><td><?= user_link($u, true) ?><?= is_admin() ? ' <a class="btn btn-xs btn-ghost" href="/quan-tri/thanh-vien/' . (int)$u['id'] . '/ho-so">🔎 Hồ sơ &amp; lịch sử</a>' : '' ?><div class="small muted">@<?= e($u['username']) ?> · <?= e($u['email']) ?> <?= (int)$u['email_verified'] ? '✅' : '<span title="Chưa xác minh email">✉️?</span>' ?></div>
    <?= $u['is_banned'] ? '<div class="small text-bad">Đã khoá: ' . e($u['ban_reason']) . '</div>' : '' ?></td>
  <td class="hide-sm small"><?= e(user_type_label($u['user_type'])) ?><?= $u['class_name'] ? ' · ' . e($u['class_name']) : '' ?><?= $u['grad_year'] ? ' · K' . (int)$u['grad_year'] : '' ?><br><span class="muted">Tham gia <?= fmt_date($u['created_at']) ?><?= $u['last_seen'] ? ' · online ' . fmt_date($u['last_seen']) : '' ?></span></td>
  <td><?php if (uid() === (int)$u['id']): ?><span class="small muted">(bạn)</span><?php else: ?><form method="post" action="/quan-tri/thanh-vien/<?= (int)$u['id'] ?>" class="stack"><?= csrf_field() ?>
    <?= is_admin() ? '<span class="inline-form"><select name="role" class="input-xs">' . options(ROLES, $u['role']) . '</select><button name="action" value="role" class="btn btn-xs btn-ghost">Đổi vai trò</button></span>' : '' ?>
    <?php if (is_admin() || $u['role'] === 'member'): ?><?= $u['is_banned'] ? '<button name="action" value="unban" class="btn btn-xs btn-ok">Mở khoá</button>' : '<span class="inline-form"><input name="ban_reason" class="input-xs" placeholder="Lý do khoá"><button name="action" value="ban" class="btn btn-xs btn-danger">Khoá</button></span>' ?><?php endif; ?>
    <?= is_admin() && !(int)$u['email_verified'] ? '<button name="action" value="verify" class="btn btn-xs btn-ghost">Xác minh email thủ công</button>' : '' ?>
    <?= is_admin() ? '<button name="action" value="reset" class="btn btn-xs btn-ghost" data-confirm-click="Tạo mật khẩu tạm mới cho ' . e($u['display_name']) . '?">Cấp lại mật khẩu</button>' : '' ?>
  </form><?php endif; ?></td></tr><?php endforeach; ?>
</tbody></table></div><?= pager($pg) ?>
<?php admin_page('Thành viên', 'users', (string)ob_get_clean());
});
post('/quan-tri/thanh-vien/:id', function () {
    require_mod();
    $u = row('SELECT * FROM users WHERE id = ?', [to_int(param('id'))]);
    if (!$u) throw new HttpError(404);
    if ((int)$u['id'] === uid()) throw new HttpError(400, 'Không thể tự thao tác với tài khoản của mình.');
    $a = b('action');
    $back = '/quan-tri/thanh-vien';
    if ($a === 'role') {
        require_admin();
        $role = isset(ROLES[b('role')]) ? b('role') : 'member';
        run('UPDATE users SET role = ? WHERE id = ?', [$role, $u['id']]);
        notify((int)$u['id'], 'Vai trò của bạn đã được cập nhật: ' . ROLES[$role] . '.', null);
        audit(uid(), 'set_role', '@' . $u['username'] . ' → ' . $role);
        back($back, 'Đã đổi vai trò.');
    }
    if ($a === 'ban' || $a === 'unban') {
        if (!is_admin() && $u['role'] !== 'member') throw new HttpError(403);
        if ($a === 'ban') { run('UPDATE users SET is_banned = 1, ban_reason = ? WHERE id = ?', [trim_str(b('ban_reason'), 200) ?: 'Vi phạm nội quy', $u['id']]); run('DELETE FROM sessions WHERE user_id = ?', [$u['id']]); }
        else run('UPDATE users SET is_banned = 0, ban_reason = NULL WHERE id = ?', [$u['id']]);
        audit(uid(), $a, '@' . $u['username']);
        back($back, $a === 'ban' ? 'Đã khoá tài khoản.' : 'Đã mở khoá.');
    }
    if ($a === 'verify') {
        require_admin();
        run('UPDATE users SET email_verified = 1 WHERE id = ?', [$u['id']]);
        audit(uid(), 'manual_verify', '@' . $u['username']);
        back($back, 'Đã xác minh email cho @' . $u['username'] . '.');
    }
    if ($a === 'reset') {
        require_admin();
        $temp = 'TDT' . substr(str_replace(['-', '_'], 'x', token(6)), 0, 8) . random_int(1, 9);
        run('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($temp, PASSWORD_DEFAULT), $u['id']]);
        run('DELETE FROM sessions WHERE user_id = ?', [$u['id']]);
        audit(uid(), 'reset_password', '@' . $u['username']);
        if (mail_enabled() && (int)$u['email_verified']) {
            $err = smtp_send($u['email'], 'Mật khẩu tạm thời của bạn', mail_template('Mật khẩu tạm thời', [
                'Chào ' . $u['display_name'] . ',', 'Ban quản trị đã cấp lại mật khẩu cho tài khoản @' . $u['username'] . '. Mật khẩu tạm của bạn là:',
                'Hãy đăng nhập và đổi mật khẩu ngay trong Cài đặt tài khoản.'], site_url() . '/dang-nhap', 'Đăng nhập', $temp));
            if (!$err) back($back, 'Đã gửi mật khẩu tạm tới email ' . $u['email'] . '.');
        }
        back($back, 'Mật khẩu tạm của @' . $u['username'] . ': ' . $temp . ' — hãy gửi riêng cho thành viên và nhắc họ đổi mật khẩu ngay.', 'info');
    }
    throw new HttpError(400);
});

// =========================================================== Tin tức
get('/quan-tri/tin-tuc', function () {
    require_mod();
    $list = rows('SELECT * FROM announcements ORDER BY is_pinned DESC, created_at DESC LIMIT 200');
    start(); ?>
<?= page_head('📢 Tin tức & Sự kiện', null, '<a class="btn btn-sm" href="/quan-tri/tin-tuc/moi">+ Đăng tin</a>') ?>
<div class="card p0"><table class="table"><tbody><?php foreach ($list as $n): ?><tr><td><?= $n['is_pinned'] ? '📌 ' : '' ?><a href="/tin-tuc/<?= (int)$n['id'] ?>"><?= e($n['title']) ?></a><div class="small muted"><?= e(kind_label($n['kind'])) ?> · <?= fmt_date($n['created_at']) ?><?= $n['event_date'] ? ' · diễn ra ' . e(vn_date($n['event_date'])) : '' ?></div></td>
  <td><a class="btn btn-xs btn-ghost" href="/quan-tri/tin-tuc/<?= (int)$n['id'] ?>/sua">Sửa</a>
  <form class="inline" method="post" action="/quan-tri/tin-tuc/<?= (int)$n['id'] ?>/xoa" data-confirm="Xoá tin này?"><?= csrf_field() ?><button class="btn btn-xs btn-ghost">Xoá</button></form></td></tr><?php endforeach; ?></tbody></table></div>
<?php admin_page('Tin tức', 'news', (string)ob_get_clean());
});
function news_form(array $n = []): never {
    $id = $n['id'] ?? null;
    start(); ?>
<form class="card form" method="post" action="/quan-tri/tin-tuc/<?= $id ? (int)$id : 'moi' ?>"><?= csrf_field() ?>
  <h1><?= $id ? 'Sửa tin' : 'Đăng tin mới' ?></h1>
  <?= field('Tiêu đề', '<input name="title" required maxlength="200" value="' . e($n['title'] ?? '') . '">') ?>
  <div class="row-3">
    <?= field('Loại', '<select name="kind">' . options(['news' => 'Tin tức', 'event' => 'Sự kiện', 'exam' => 'Thi cử'], $n['kind'] ?? 'news') . '</select>') ?>
    <?= field('Ngày diễn ra (sự kiện)', '<input type="date" name="event_date" value="' . e($n['event_date'] ?? '') . '">') ?>
    <label class="check"><input type="checkbox" name="is_pinned" value="1"<?= chk(!empty($n['is_pinned'])) ?>> Ghim lên đầu</label>
  </div>
  <?= field('Nội dung', '<textarea name="body" rows="14" required maxlength="30000">' . e($n['body'] ?? '') . '</textarea>', 'Dùng **đậm**, dán link trực tiếp. Dòng trống để tách đoạn.') ?>
  <label class="check"><input type="checkbox" name="notify_all" value="1"> Gửi thông báo trên web tới tất cả thành viên</label>
  <?php if (mail_enabled()): ?><label class="check"><input type="checkbox" name="email_all" value="1"> Gửi kèm email tới các thành viên đã xác minh và bật nhận email (Gmail giới hạn ~500 thư/ngày)</label><?php endif; ?>
  <div class="form-actions"><button class="btn">Lưu</button><a class="btn btn-ghost" href="/quan-tri/tin-tuc">Huỷ</a></div>
</form>
<?php admin_page($id ? 'Sửa tin' : 'Đăng tin', 'news', (string)ob_get_clean());
}
get('/quan-tri/tin-tuc/moi', function () { require_mod(); news_form(); });
get('/quan-tri/tin-tuc/:id/sua', function () {
    require_mod();
    $n = row('SELECT * FROM announcements WHERE id = ?', [to_int(param('id'))]);
    if (!$n) throw new HttpError(404);
    news_form($n);
});
post('/quan-tri/tin-tuc/:id', function () {
    require_mod();
    $v = ['title' => trim_str(b('title'), 200), 'body' => trim_str(b('body'), 30000), 'kind' => in_array(b('kind'), ['news', 'event', 'exam'], true) ? b('kind') : 'news',
        'event_date' => preg_match('/^\d{4}-\d{2}-\d{2}$/', b('event_date')) ? b('event_date') : null, 'is_pinned' => b('is_pinned') === '1' ? 1 : 0];
    if (mb_strlen($v['title']) < 3 || mb_strlen($v['body']) < 3) back('/quan-tri/tin-tuc', 'Vui lòng nhập tiêu đề và nội dung.', 'error');
    if (param('id') === 'moi') {
        run('INSERT INTO announcements(user_id, title, body, kind, event_date, is_pinned, created_at) VALUES (?,?,?,?,?,?,?)', [uid(), $v['title'], $v['body'], $v['kind'], $v['event_date'], $v['is_pinned'], time()]);
        $id = last_id();
    } else {
        $id = to_int(param('id'));
        if (!val('SELECT 1 FROM announcements WHERE id = ?', [$id])) throw new HttpError(404);
        run('UPDATE announcements SET title=?, body=?, kind=?, event_date=?, is_pinned=?, updated_at=? WHERE id=?', [$v['title'], $v['body'], $v['kind'], $v['event_date'], $v['is_pinned'], time(), $id]);
    }
    $link = '/tin-tuc/' . $id;
    if (b('notify_all') === '1') {
        $now = time();
        run('INSERT INTO notifications(user_id, text, link, created_at) SELECT id, ?, ?, ? FROM users WHERE is_banned = 0', ['📢 ' . excerpt($v['title'], 80), $link, $now]);
    }
    $queued = 0;
    if (b('email_all') === '1' && mail_enabled()) {
        $html = mail_template($v['title'], [excerpt($v['body'], 600)], site_url() . $link, 'Đọc tin đầy đủ');
        foreach (rows('SELECT email FROM users WHERE is_banned = 0 AND email_verified = 1 AND email_notify = 1') as $r) { queue_mail($r['email'], '📢 ' . mb_substr($v['title'], 0, 150), $html); $queued++; }
    }
    audit(uid(), 'save_news', '#' . $id . ' ' . $v['title']);
    redirect($link, 'Đã lưu tin.' . ($queued ? " Đang gửi dần $queued email." : ''));
});
post('/quan-tri/tin-tuc/:id/xoa', function () {
    require_mod();
    run('DELETE FROM announcements WHERE id = ?', [to_int(param('id'))]);
    audit(uid(), 'delete_news', '#' . param('id'));
    redirect('/quan-tri/tin-tuc', 'Đã xoá.');
});

// =========================================================== Câu lạc bộ
get('/quan-tri/cau-lac-bo', function () {
    require_mod();
    $list = rows("SELECT cl.*, (SELECT COUNT(*) FROM club_members m WHERE m.club_id = cl.id AND m.status='approved') members,
      (SELECT COUNT(*) FROM club_members m WHERE m.club_id = cl.id AND m.status='pending') pending FROM clubs cl ORDER BY cl.is_active DESC, cl.name");
    start(); ?>
<?= page_head('🎨 Câu lạc bộ', 'Để giao quyền chủ nhiệm: vào trang CLB, bấm ★ cạnh thành viên.', '<a class="btn btn-sm" href="/quan-tri/cau-lac-bo/moi">+ Thêm CLB</a>') ?>
<div class="card p0"><table class="table"><tbody><?php foreach ($list as $cl): ?><tr class="<?= $cl['is_active'] ? '' : 'is-hidden' ?>"><td><?= e($cl['icon']) ?> <a href="/cau-lac-bo/<?= e($cl['slug']) ?>"><?= e($cl['name']) ?></a> <?= $cl['is_active'] ? '' : '<span class="tag">Đã ẩn</span>' ?>
  <div class="small muted"><?= e($cl['category'] ?? '') ?> · <?= (int)$cl['members'] ?> thành viên<?= $cl['pending'] ? ' · ' . (int)$cl['pending'] . ' chờ duyệt' : '' ?></div></td>
  <td><a class="btn btn-xs btn-ghost" href="/quan-tri/cau-lac-bo/<?= (int)$cl['id'] ?>/sua">Sửa</a></td></tr><?php endforeach; ?></tbody></table></div>
<?php admin_page('Câu lạc bộ', 'clubs', (string)ob_get_clean());
});
function club_form(array $cl = []): never {
    $id = $cl['id'] ?? null;
    start(); ?>
<form class="card form" method="post" action="/quan-tri/cau-lac-bo/<?= $id ? (int)$id : 'moi' ?>"><?= csrf_field() ?>
  <h1><?= $id ? 'Sửa câu lạc bộ' : 'Thêm câu lạc bộ' ?></h1>
  <div class="row-3">
    <?= field('Tên CLB', '<input name="name" required maxlength="80" value="' . e($cl['name'] ?? '') . '">') ?>
    <?= field('Biểu tượng (emoji)', '<input name="icon" maxlength="8" value="' . e($cl['icon'] ?? '★') . '">') ?>
    <?= field('Màu chủ đạo', '<input name="color" type="color" value="' . e($cl['color'] ?? '#2563eb') . '">') ?>
  </div>
  <div class="row-2">
    <?= field('Nhóm', '<input name="category" maxlength="40" value="' . e($cl['category'] ?? '') . '" list="club-cats" placeholder="Học thuật / Thể thao / Nghệ thuật / Xã hội"><datalist id="club-cats"><option>Học thuật</option><option>Thể thao</option><option>Nghệ thuật</option><option>Xã hội</option></datalist>') ?>
    <?= field('Lịch sinh hoạt', '<input name="meeting_time" maxlength="120" value="' . e($cl['meeting_time'] ?? '') . '" placeholder="VD: 16h30 thứ Sáu hằng tuần, phòng 204">') ?>
  </div>
  <?= field('Mô tả ngắn', '<input name="short_desc" maxlength="200" value="' . e($cl['short_desc'] ?? '') . '">') ?>
  <?= field('Giới thiệu chi tiết', '<textarea name="description" rows="8" maxlength="10000">' . e($cl['description'] ?? '') . '</textarea>') ?>
  <?= field('Liên hệ', '<input name="contact" maxlength="200" value="' . e($cl['contact'] ?? '') . '" placeholder="GV phụ trách, fanpage…">') ?>
  <label class="check"><input type="checkbox" name="open_join" value="1"<?= chk(!isset($cl['open_join']) || (int)$cl['open_join']) ?>> Đang nhận thành viên mới</label>
  <label class="check"><input type="checkbox" name="is_active" value="1"<?= chk(!isset($cl['is_active']) || (int)$cl['is_active']) ?>> Hiển thị công khai</label>
  <div class="form-actions"><button class="btn">Lưu</button><a class="btn btn-ghost" href="/quan-tri/cau-lac-bo">Huỷ</a></div>
</form>
<?php admin_page($id ? 'Sửa CLB' : 'Thêm CLB', 'clubs', (string)ob_get_clean());
}
get('/quan-tri/cau-lac-bo/moi', function () { require_mod(); club_form(); });
get('/quan-tri/cau-lac-bo/:id/sua', function () {
    require_mod();
    $cl = row('SELECT * FROM clubs WHERE id = ?', [to_int(param('id'))]);
    if (!$cl) throw new HttpError(404);
    club_form($cl);
});
post('/quan-tri/cau-lac-bo/:id', function () {
    require_mod();
    $v = ['name' => trim_str(b('name'), 80), 'icon' => trim_str(b('icon'), 8) ?: '★', 'color' => preg_match('/^#[0-9a-f]{6}$/i', b('color')) ? b('color') : '#2563eb',
        'category' => trim_str(b('category'), 40), 'meeting_time' => trim_str(b('meeting_time'), 120), 'short_desc' => trim_str(b('short_desc'), 200),
        'description' => trim_str(b('description'), 10000), 'contact' => trim_str(b('contact'), 200), 'open_join' => b('open_join') === '1' ? 1 : 0, 'is_active' => b('is_active') === '1' ? 1 : 0];
    if (mb_strlen($v['name']) < 3) back('/quan-tri/cau-lac-bo', 'Tên CLB quá ngắn.', 'error');
    if (param('id') === 'moi') {
        $slug = slugify($v['name']);
        while (val('SELECT 1 FROM clubs WHERE slug = ?', [$slug])) $slug .= '-' . random_int(10, 99);
        run('INSERT INTO clubs(slug,name,icon,color,category,short_desc,description,meeting_time,contact,open_join,is_active,created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)',
            [$slug, $v['name'], $v['icon'], $v['color'], $v['category'], $v['short_desc'], $v['description'], $v['meeting_time'], $v['contact'], $v['open_join'], $v['is_active'], time()]);
    } else {
        $cl = row('SELECT * FROM clubs WHERE id = ?', [to_int(param('id'))]);
        if (!$cl) throw new HttpError(404);
        $slug = $cl['slug'];
        run('UPDATE clubs SET name=?, icon=?, color=?, category=?, short_desc=?, description=?, meeting_time=?, contact=?, open_join=?, is_active=? WHERE id=?',
            [$v['name'], $v['icon'], $v['color'], $v['category'], $v['short_desc'], $v['description'], $v['meeting_time'], $v['contact'], $v['open_join'], $v['is_active'], $cl['id']]);
    }
    audit(uid(), 'save_club', $v['name']);
    redirect($v['is_active'] ? '/cau-lac-bo/' . $slug : '/quan-tri/cau-lac-bo', 'Đã lưu câu lạc bộ.');
});

// =========================================================== Chuyên mục diễn đàn
get('/quan-tri/chuyen-muc', function () {
    require_admin();
    $cats = rows('SELECT cat.*, (SELECT COUNT(*) FROM threads t WHERE t.category_id = cat.id) n FROM categories cat ORDER BY sort, id');
    $row = function (array $cat = []) {
        $id = $cat['id'] ?? null;
        return '<form class="card form cat-edit" method="post" action="/quan-tri/chuyen-muc/' . ($id ? (int)$id : 'moi') . '">' . csrf_field() . '<div class="row-cat">'
            . '<input name="icon" maxlength="8" value="' . e($cat['icon'] ?? '💬') . '" aria-label="Biểu tượng">'
            . '<input name="name" maxlength="80" value="' . e($cat['name'] ?? '') . '" placeholder="Tên chuyên mục" required>'
            . '<input name="description" maxlength="200" value="' . e($cat['description'] ?? '') . '" placeholder="Mô tả">'
            . '<input name="sort" type="number" value="' . (int)($cat['sort'] ?? 99) . '" aria-label="Thứ tự">'
            . '<label class="check"><input type="checkbox" name="mod_only" value="1"' . chk(!empty($cat['mod_only'])) . '> Chỉ BQT đăng</label>'
            . '<button class="btn btn-xs">' . ($id ? 'Lưu' : 'Thêm') . '</button>'
            . ($id && !(int)$cat['n'] ? '<button name="delete" value="1" class="btn btn-xs btn-ghost" data-confirm-click="Xoá chuyên mục?">Xoá</button>' : ($id ? '<small class="muted">' . (int)$cat['n'] . ' chủ đề</small>' : ''))
            . '</div></form>';
    };
    admin_page('Chuyên mục', 'cats', '<h1>🗂 Chuyên mục diễn đàn</h1>' . implode('', array_map($row, $cats)) . '<h3>Thêm chuyên mục</h3>' . $row());
});
post('/quan-tri/chuyen-muc/:id', function () {
    require_admin();
    $v = ['icon' => trim_str(b('icon'), 8) ?: '💬', 'name' => trim_str(b('name'), 80), 'description' => trim_str(b('description'), 200), 'sort' => to_int(b('sort'), 99), 'mod_only' => b('mod_only') === '1' ? 1 : 0];
    if (param('id') === 'moi') {
        if (mb_strlen($v['name']) < 2) redirect('/quan-tri/chuyen-muc', 'Tên quá ngắn.', 'error');
        $slug = slugify($v['name']);
        while (val('SELECT 1 FROM categories WHERE slug = ?', [$slug])) $slug .= '-2';
        run('INSERT INTO categories(slug,name,description,icon,sort,mod_only) VALUES (?,?,?,?,?,?)', [$slug, $v['name'], $v['description'], $v['icon'], $v['sort'], $v['mod_only']]);
    } else {
        $id = to_int(param('id'));
        if (b('delete') === '1') {
            if (val('SELECT 1 FROM threads WHERE category_id = ?', [$id])) redirect('/quan-tri/chuyen-muc', 'Chuyên mục còn chủ đề, không thể xoá.', 'error');
            run('DELETE FROM categories WHERE id = ?', [$id]);
        } else {
            if (mb_strlen($v['name']) < 2) redirect('/quan-tri/chuyen-muc', 'Tên quá ngắn.', 'error');
            run('UPDATE categories SET name=?, description=?, icon=?, sort=?, mod_only=? WHERE id=?', [$v['name'], $v['description'], $v['icon'], $v['sort'], $v['mod_only'], $id]);
        }
    }
    audit(uid(), 'save_category', $v['name']);
    redirect('/quan-tri/chuyen-muc', 'Đã lưu.');
});

// =========================================================== Email (Gmail SMTP)
get('/quan-tri/email', function () {
    require_admin();
    $stats = [];
    foreach (rows('SELECT status, COUNT(*) n FROM mail_queue GROUP BY status') as $r) $stats[$r['status']] = (int)$r['n'];
    $failed = rows("SELECT to_email, subject, error, created_at FROM mail_queue WHERE status = 'failed' ORDER BY id DESC LIMIT 10");
    $hasPass = setting('mail_pass') !== '';
    start(); ?>
<h1>📧 Email (Gmail)</h1>
<?= mail_enabled() ? '<div class="flash flash-success">✅ Đang bật gửi email từ <strong>' . e(setting('mail_user')) . '</strong>.</div>' : '<div class="flash flash-info">Chưa bật gửi email. Khi chưa bật, thành viên đăng ký không cần xác minh email và quên mật khẩu phải nhờ Quản trị viên cấp lại.</div>' ?>
<section class="card guide">
  <h3>Cách lấy “Mật khẩu ứng dụng” Gmail (làm 1 lần, khoảng 3 phút)</h3>
  <ol class="small">
    <li>Dùng một tài khoản Gmail riêng cho trường (ví dụ <em>thpttongduytan.congdong@gmail.com</em>) – không nên dùng Gmail cá nhân.</li>
    <li>Mở <a href="https://myaccount.google.com/signinoptions/twosv" target="_blank" rel="noopener">myaccount.google.com → Bảo mật → Xác minh 2 bước</a> và <strong>bật</strong> xác minh 2 bước.</li>
    <li>Mở <a href="https://myaccount.google.com/apppasswords" target="_blank" rel="noopener">myaccount.google.com/apppasswords</a>, đặt tên ứng dụng (VD: <em>Website TDT</em>) → <strong>Tạo</strong>.</li>
    <li>Google hiện mật khẩu 16 ký tự (dạng <code>abcd efgh ijkl mnop</code>). Sao chép và dán vào ô “Mật khẩu ứng dụng” bên dưới. <strong>Không</strong> dùng mật khẩu đăng nhập Gmail thường.</li>
    <li>Bấm <strong>Lưu</strong>, rồi <strong>Gửi email thử</strong> để kiểm tra.</li>
  </ol>
</section>
<form class="card form" method="post" action="/quan-tri/email" autocomplete="off"><?= csrf_field() ?>
  <h2>Cấu hình gửi thư</h2>
  <label class="check"><input type="checkbox" name="mail_enabled" value="1"<?= chk(setting('mail_enabled') === '1') ?>> <strong>Bật gửi email</strong></label>
  <div class="row-2">
    <?= field('Địa chỉ Gmail gửi thư', '<input name="mail_user" type="email" maxlength="120" value="' . e(setting('mail_user')) . '" placeholder="ten.truong@gmail.com" autocomplete="off">') ?>
    <?= field('Mật khẩu ứng dụng (16 ký tự)', '<input name="mail_pass" type="password" maxlength="64" value="" placeholder="' . ($hasPass ? '•••••••••••••••• (đã lưu – để trống nếu không đổi)' : 'abcd efgh ijkl mnop') . '" autocomplete="new-password">', 'Được mã hoá khi lưu vào cơ sở dữ liệu.') ?>
  </div>
  <?= field('Tên người gửi', '<input name="mail_from_name" maxlength="80" value="' . e(setting('mail_from_name')) . '">') ?>
  <label class="check"><input type="checkbox" name="require_email_verify" value="1"<?= chk(setting('require_email_verify') === '1') ?>> Bắt buộc thành viên mới xác minh email bằng mã 6 số trước khi đăng bài</label>
  <details class="small"><summary>Nâng cao (máy chủ SMTP khác)</summary>
    <div class="row-3">
      <?= field('Máy chủ SMTP', '<input name="mail_host" maxlength="120" value="' . e(setting('mail_host')) . '">') ?>
      <?= field('Cổng', '<input name="mail_port" type="number" value="' . e(setting('mail_port')) . '">') ?>
      <?= field('Mã hoá', '<select name="mail_secure">' . options(['ssl' => 'SSL (cổng 465)', 'tls' => 'STARTTLS (cổng 587)', 'none' => 'Không mã hoá (chỉ thử nghiệm)'], setting('mail_secure')) . '</select>') ?>
    </div>
  </details>
  <div class="form-actions"><button class="btn">Lưu cấu hình</button></div>
</form>
<form class="card form" method="post" action="/quan-tri/email/thu"><?= csrf_field() ?>
  <h2>Gửi email thử</h2>
  <div class="inline-form"><input name="to" type="email" required value="<?= e(user()['email']) ?>"><button class="btn btn-sm">Gửi thử</button></div>
</form>
<section class="card"><h3>Hàng đợi email thông báo</h3>
  <p class="small muted">Email thông báo được gửi dần sau mỗi lượt truy cập website (hosting miễn phí không có tác vụ định kỳ). Gmail cho phép khoảng 500 thư/ngày.</p>
  <p class="small">Chờ gửi: <strong><?= $stats['queued'] ?? 0 ?></strong> · Đã gửi (14 ngày): <strong><?= $stats['sent'] ?? 0 ?></strong> · Lỗi: <strong><?= $stats['failed'] ?? 0 ?></strong></p>
  <?php if ($failed): ?><table class="table small"><tbody><?php foreach ($failed as $m): ?><tr><td><?= e($m['to_email']) ?><div class="muted"><?= e($m['subject']) ?></div></td><td class="text-bad"><?= e($m['error']) ?></td></tr><?php endforeach; ?></tbody></table>
    <form method="post" action="/quan-tri/email/thu-lai" class="inline"><?= csrf_field() ?><button class="btn btn-xs btn-ghost">Gửi lại các thư lỗi</button></form><?php endif; ?>
</section>
<?php admin_page('Email', 'mail', (string)ob_get_clean());
});
post('/quan-tri/email', function () {
    require_admin();
    $user = strtolower(trim_str(b('mail_user'), 120));
    if ($user !== '' && !valid_email($user)) redirect('/quan-tri/email', 'Địa chỉ Gmail không hợp lệ.', 'error');
    $pass = preg_replace('/\s+/', '', b('mail_pass'));
    set_setting('mail_user', $user);
    if ($pass !== '') set_setting('mail_pass', encrypt_secret($pass));
    set_setting('mail_from_name', trim_str(b('mail_from_name'), 80) ?: setting('site_name'));
    set_setting('mail_host', trim_str(b('mail_host'), 120) ?: 'smtp.gmail.com');
    $port = to_int(b('mail_port'), 465);
    set_setting('mail_port', (string)($port > 0 && $port < 65536 ? $port : 465));
    set_setting('mail_secure', in_array(b('mail_secure'), ['ssl', 'tls', 'none'], true) ? b('mail_secure') : 'ssl');
    set_setting('require_email_verify', b('require_email_verify') === '1' ? '1' : '0');
    $enable = b('mail_enabled') === '1';
    if ($enable && ($user === '' || setting('mail_pass') === '')) { set_setting('mail_enabled', '0'); redirect('/quan-tri/email', 'Cần nhập Gmail và Mật khẩu ứng dụng trước khi bật gửi email.', 'error'); }
    set_setting('mail_enabled', $enable ? '1' : '0');
    audit(uid(), 'save_mail_settings', $user);
    redirect('/quan-tri/email', 'Đã lưu cấu hình email.' . ($enable ? ' Hãy bấm “Gửi thử” để kiểm tra.' : ''));
});
post('/quan-tri/email/thu', function () {
    require_admin();
    $to = strtolower(trim_str(b('to'), 120));
    if (!rate_limit('mailtest:' . uid(), 10, 3600)) redirect('/quan-tri/email', 'Bạn đã gửi thử nhiều lần, vui lòng chờ.', 'error');
    $err = smtp_send($to, 'Email thử từ ' . setting('site_name'), mail_template('Gửi email thành công! 🎉', [
        'Nếu bạn đọc được thư này, website đã gửi email qua Gmail đúng cách.',
        'Thành viên sẽ nhận được mã xác minh tài khoản, mã đặt lại mật khẩu và thông báo qua email này.'], site_url(), 'Mở website'));
    if ($err) redirect('/quan-tri/email', 'Gửi thử thất bại: ' . $err, 'error');
    redirect('/quan-tri/email', 'Đã gửi email thử tới ' . $to . '. Kiểm tra hộp thư (kể cả mục Spam).');
});
post('/quan-tri/email/thu-lai', function () {
    require_admin();
    run("UPDATE mail_queue SET status = 'queued', attempts = 0, next_try_at = 0 WHERE status = 'failed'");
    redirect('/quan-tri/email', 'Đã đưa các thư lỗi vào hàng đợi gửi lại.');
});

// =========================================================== Cài đặt chung
const SETTING_FIELDS = [
    ['school_name', 'Tên trường', 'input'], ['brand_name', 'Tên thương hiệu ngắn (hiện trên thanh đầu trang, VD: TDT Hub)', 'input'], ['site_name', 'Tên website', 'input'], ['tagline', 'Khẩu hiệu', 'input'],
    ['address', 'Địa chỉ', 'input'], ['contact_phone', 'Số điện thoại liên hệ', 'input'], ['contact_email', 'Email liên hệ', 'input'],
    ['facebook_url', 'Fanpage Facebook của cộng đồng (URL)', 'input'],
    ['school_official_url', 'Website / Fanpage CHÍNH THỨC của nhà trường (URL, để học sinh xem thông báo chính thức)', 'input'],
    ['exam_date', 'Ngày thi tốt nghiệp (đếm ngược)', 'date'], ['exam_label', 'Nhãn đếm ngược', 'input'],
    ['confession_prefix', 'Tiền tố số confession (VD: TDT → #TDT12)', 'input'],
    ['allow_registration', 'Cho phép đăng ký thành viên mới', 'bool'],
    ['confession_require_login', 'Bắt buộc đăng nhập khi gửi confession', 'bool'],
    ['banned_words', 'Từ ngữ cấm (phân cách bằng dấu phẩy)', 'textarea'],
    ['about', 'Trang Giới thiệu', 'textarea'], ['rules', 'Nội quy cộng đồng', 'textarea'], ['privacy', 'Chính sách quyền riêng tư', 'textarea'],
];
get('/quan-tri/cai-dat', function () {
    require_admin();
    $html = '<form class="card form" method="post" action="/quan-tri/cai-dat">' . csrf_field() . '<h1>🔧 Cài đặt chung</h1>';
    foreach (SETTING_FIELDS as [$k, $label, $type]) {
        if ($type === 'bool') $html .= '<label class="check"><input type="checkbox" name="' . $k . '" value="1"' . chk(setting($k) === '1') . '> ' . e($label) . '</label>';
        elseif ($type === 'textarea') $html .= field($label, '<textarea name="' . $k . '" rows="' . ($k === 'banned_words' ? 3 : 8) . '">' . e(setting($k)) . '</textarea>');
        else $html .= field($label, '<input name="' . $k . '" type="' . ($type === 'date' ? 'date' : 'text') . '" value="' . e(setting($k)) . '" maxlength="300">');
    }
    $html .= '<div class="form-actions"><button class="btn">Lưu cài đặt</button></div></form>';
    admin_page('Cài đặt', 'settings', $html);
});
post('/quan-tri/cai-dat', function () {
    require_admin();
    foreach (SETTING_FIELDS as [$k, , $type]) {
        $v = $type === 'bool' ? (b($k) === '1' ? '1' : '0') : trim_str(b($k), $type === 'textarea' ? 20000 : 300);
        if ($type === 'date' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) $v = DEFAULT_SETTINGS[$k];
        if (in_array($k, ['facebook_url', 'school_official_url'], true) && $v !== '' && !str_starts_with($v, 'https://')) $v = '';
        if ($k === 'confession_prefix') $v = substr((string)preg_replace('/[^A-Za-z0-9]/', '', $v), 0, 8) ?: 'TDT';
        set_setting($k, $v);
    }
    audit(uid(), 'save_settings', null);
    redirect('/quan-tri/cai-dat', 'Đã lưu cài đặt.');
});

// =========================================================== Nhật ký & sao lưu
get('/quan-tri/nhat-ky', function () {
    require_admin();
    $logs = rows('SELECT l.*, u.username FROM audit_log l LEFT JOIN users u ON u.id = l.user_id ORDER BY l.created_at DESC, l.id DESC LIMIT 300');
    start(); ?>
<h1>📜 Nhật ký &amp; Sao lưu</h1>
<section class="card"><h3>Sao lưu dữ liệu</h3>
  <p class="small muted">Tải về toàn bộ cơ sở dữ liệu dạng tệp .sql (khôi phục được bằng phpMyAdmin → Import). Tệp tài liệu trong thư mục <code>storage/uploads</code> hãy tải định kỳ qua File Manager/FTP. Nên sao lưu ít nhất mỗi tháng.</p>
  <form method="post" action="/quan-tri/sao-luu" class="inline"><?= csrf_field() ?><button class="btn btn-sm">💾 Tải bản sao lưu (.sql)</button></form>
</section>
<div class="card p0"><table class="table small"><thead><tr><th>Thời gian</th><th>Người thực hiện</th><th>Hành động</th><th class="hide-sm">Chi tiết</th></tr></thead><tbody>
<?php foreach ($logs as $l): ?><tr><td><?= fmt_datetime($l['created_at']) ?></td><td><?= $l['username'] ? '@' . e($l['username']) : '—' ?></td><td><?= e($l['action']) ?></td><td class="hide-sm"><?= e($l['detail'] ?? '') ?> <span class="muted"><?= e($l['ip'] ?? '') ?></span></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php admin_page('Nhật ký', 'log', (string)ob_get_clean());
});
post('/quan-tri/sao-luu', function () {
    require_admin();
    @set_time_limit(120);
    audit(uid(), 'backup', null);
    set_setting('last_backup_at', (string)time());
    $pdo = db();
    while (ob_get_level()) ob_end_clean();
    header('Content-Type: application/sql; charset=utf-8');
    header('Content-Disposition: attachment; filename="tdt-portal-' . date('Y-m-d-His') . '.sql"');
    header('Cache-Control: no-store');
    echo "-- Sao lưu Cổng cộng đồng THPT Tống Duy Tân – " . date('d/m/Y H:i') . "\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\n\n";
    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    foreach ($tables as $t) {
        if (in_array($t, ['rate_limits', 'sessions'], true)) continue;
        $create = $pdo->query("SHOW CREATE TABLE `$t`")->fetch(PDO::FETCH_NUM)[1];
        echo "DROP TABLE IF EXISTS `$t`;\n$create;\n";
        $st = $pdo->query("SELECT * FROM `$t`");
        $batch = [];
        while ($r = $st->fetch(PDO::FETCH_NUM)) {
            $batch[] = '(' . implode(',', array_map(fn($v) => $v === null ? 'NULL' : (is_int($v) || is_float($v) ? (string)$v : $pdo->quote((string)$v)), $r)) . ')';
            if (count($batch) >= 100) { echo "INSERT INTO `$t` VALUES\n" . implode(",\n", $batch) . ";\n"; $batch = []; }
        }
        if ($batch) echo "INSERT INTO `$t` VALUES\n" . implode(",\n", $batch) . ";\n";
        echo "\n";
    }
    echo "SET FOREIGN_KEY_CHECKS = 1;\n";
    throw new Done();
});
