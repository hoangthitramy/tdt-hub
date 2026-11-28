<?php
/**
 * Hồ sơ chi tiết một thành viên – CHỈ Quản trị viên xem được.
 * Gồm thông tin tài khoản, lịch sử hoạt động, lịch sử đăng nhập, thiết bị đang đăng nhập, nhật ký quản trị.
 * Mật khẩu không bao giờ hiển thị (chỉ lưu dạng băm một chiều).
 */
declare(strict_types=1);

const LOGIN_ACTIONS = ['login' => ['✅', 'Đăng nhập'], 'login_failed' => ['⚠️', 'Nhập sai mật khẩu'], 'login_banned' => ['⛔', 'Đăng nhập khi đang bị khoá'],
    'logout' => ['↪', 'Đăng xuất'], 'register' => ['🆕', 'Tạo tài khoản'], 'verify_email' => ['📧', 'Xác minh email'], 'forgot_password' => ['🔑', 'Yêu cầu mã quên mật khẩu'],
    'reset_password_email' => ['🔑', 'Đặt lại mật khẩu qua email'], 'change_email' => ['✉️', 'Đổi email']];

function user_timeline(int $id, int $limit = 80): array {
    $items = [];
    $add = function (string $type, string $icon, string $label, string $text, string $link, $time, bool $hidden = false) use (&$items) {
        $items[] = compact('type', 'icon', 'label', 'text', 'link', 'time', 'hidden');
    };
    foreach (rows('SELECT id, body, images, video, is_hidden, created_at FROM posts WHERE user_id = ? ORDER BY id DESC LIMIT 40', [$id]) as $r)
        $add('post', '📝', 'Đăng bài viết', excerpt($r['body'], 140) ?: ($r['video'] ? '(video)' : '(ảnh)'), '/bai-viet/' . $r['id'], $r['created_at'], (bool)$r['is_hidden']);
    foreach (rows('SELECT id, post_id, body, media, is_hidden, created_at FROM post_comments WHERE user_id = ? ORDER BY id DESC LIMIT 40', [$id]) as $r)
        $add('pcomment', '💬', 'Bình luận bài viết', excerpt($r['body'], 140) ?: '(ảnh/video)', '/bai-viet/' . $r['post_id'] . '#bl-' . $r['id'], $r['created_at'], (bool)$r['is_hidden']);
    foreach (rows('SELECT id, title, is_hidden, created_at FROM threads WHERE user_id = ? ORDER BY id DESC LIMIT 30', [$id]) as $r)
        $add('thread', '🙋', 'Tạo chủ đề diễn đàn', $r['title'], '/chu-de/' . $r['id'], $r['created_at'], (bool)$r['is_hidden']);
    foreach (rows('SELECT id, thread_id, body, is_hidden, created_at FROM replies WHERE user_id = ? ORDER BY id DESC LIMIT 30', [$id]) as $r)
        $add('reply', '↩️', 'Trả lời diễn đàn', excerpt($r['body'], 140), '/chu-de/' . $r['thread_id'] . '#tl-' . $r['id'], $r['created_at'], (bool)$r['is_hidden']);
    foreach (rows('SELECT id, title, status, created_at FROM documents WHERE user_id = ? ORDER BY id DESC LIMIT 30', [$id]) as $r)
        $add('document', '📚', 'Chia sẻ tài liệu (' . (DOC_STATUS[$r['status']][0] ?? $r['status']) . ')', $r['title'], '/tai-lieu/' . $r['id'], $r['created_at'], $r['status'] !== 'approved');
    foreach (rows('SELECT id, number, body, status, created_at FROM confessions WHERE author_id = ? ORDER BY id DESC LIMIT 30', [$id]) as $r)
        $add('confession', '💌', 'Gửi confession ẩn danh (' . ['pending' => 'chờ duyệt', 'approved' => 'đã đăng', 'rejected' => 'không duyệt'][$r['status']] . ')', excerpt($r['body'], 140),
            $r['number'] ? '/confession/' . $r['number'] : '/quan-tri/confession?tt=' . $r['status'], $r['created_at'], $r['status'] !== 'approved');
    foreach (rows('SELECT cc.id, cc.body, cc.is_anonymous, cc.is_hidden, cc.created_at, cf.number FROM confession_comments cc JOIN confessions cf ON cf.id = cc.confession_id WHERE cc.user_id = ? ORDER BY cc.id DESC LIMIT 30', [$id]) as $r)
        $add('ccomment', '🗨️', 'Bình luận confession' . ((int)$r['is_anonymous'] ? ' (ẩn danh)' : ''), excerpt($r['body'], 140), '/confession/' . $r['number'] . '#bl-' . $r['id'], $r['created_at'], (bool)$r['is_hidden']);
    foreach (rows('SELECT cl.slug, cl.name, m.status, m.role, m.created_at FROM club_members m JOIN clubs cl ON cl.id = m.club_id WHERE m.user_id = ?', [$id]) as $r)
        $add('club', '🎨', 'Đăng ký câu lạc bộ (' . ($r['status'] === 'approved' ? ($r['role'] === 'leader' ? 'chủ nhiệm' : 'đã vào') : 'chờ duyệt') . ')', $r['name'], '/cau-lac-bo/' . $r['slug'], $r['created_at']);
    foreach (rows('SELECT target_type, target_id, reason, created_at FROM reports WHERE reporter_id = ? ORDER BY id DESC LIMIT 20', [$id]) as $r)
        $add('report', '🚩', 'Gửi báo cáo vi phạm (' . (REPORT_TYPES[$r['target_type']] ?? $r['target_type']) . ' #' . $r['target_id'] . ')', $r['reason'], '/quan-tri/bao-cao', $r['created_at']);
    usort($items, fn($a, $b) => (int)$b['time'] <=> (int)$a['time']);
    return array_slice($items, 0, $limit);
}

get('/quan-tri/thanh-vien/:id/ho-so', function () {
    require_admin();
    $u = row('SELECT * FROM users WHERE id = ?', [to_int(param('id'))]);
    if (!$u) throw new HttpError(404);
    $id = (int)$u['id'];
    $s = row("SELECT
        (SELECT COUNT(*) FROM posts WHERE user_id = ?) posts, (SELECT COUNT(*) FROM post_comments WHERE user_id = ?) pcomments,
        (SELECT COUNT(*) FROM threads WHERE user_id = ?) threads, (SELECT COUNT(*) FROM replies WHERE user_id = ?) replies,
        (SELECT COUNT(*) FROM documents WHERE user_id = ?) docs, (SELECT COUNT(*) FROM confessions WHERE author_id = ?) confs,
        (SELECT COUNT(*) FROM reactions WHERE user_id = ?) reacts, (SELECT COUNT(*) FROM reports WHERE reporter_id = ?) reports_made,
        (SELECT COUNT(*) FROM reports WHERE target_type = 'user' AND target_id = ?) reports_against,
        (SELECT COUNT(*) FROM audit_log WHERE user_id = ? AND action = 'login') logins,
        (SELECT COUNT(*) FROM audit_log WHERE user_id = ? AND action = 'login_failed' AND created_at > ?) failed_week", [$id, $id, $id, $id, $id, $id, $id, $id, $id, $id, $id, time() - 7 * 86400]);
    $sessions = rows('SELECT created_at, expires_at, ip, ua FROM sessions WHERE user_id = ? AND expires_at > ? ORDER BY created_at DESC', [$id, time()]);
    $in = implode(',', array_map(fn($k) => db()->quote($k), array_keys(LOGIN_ACTIONS)));
    $logins = rows("SELECT action, detail, ip, created_at FROM audit_log WHERE user_id = ? AND action IN ($in) ORDER BY id DESC LIMIT 60", [$id]);
    $adminActs = rows("SELECT l.action, l.detail, l.created_at, a.username FROM audit_log l LEFT JOIN users a ON a.id = l.user_id
        WHERE (l.detail LIKE ? OR l.detail = ? OR l.detail LIKE ?) AND (l.user_id IS NULL OR l.user_id != ?) ORDER BY l.id DESC LIMIT 40",
        ['@' . like_escape_raw($u['username']) . ' %', '@' . $u['username'], '%user #' . $id, $id]);
    $timeline = user_timeline($id);
    $ipCount = (int)val("SELECT COUNT(DISTINCT ip) FROM audit_log WHERE user_id = ? AND action = 'login'", [$id]);
    $row = fn($k, $v) => '<div><dt>' . e($k) . '</dt><dd>' . $v . '</dd></div>';
    start(); ?>
<p class="crumbs"><a href="/quan-tri/thanh-vien">← Danh sách thành viên</a></p>
<section class="card uprofile">
  <div class="uprofile-head"><?= avatar($u, 'xl') ?>
    <div><h1><?= e($u['display_name']) ?> <?= role_badge($u) ?></h1>
      <p class="muted">@<?= e($u['username']) ?> · ID #<?= $id ?> · <a href="/thanh-vien/<?= e(rawurlencode($u['username'])) ?>" target="_blank">Xem trang cá nhân công khai ↗</a></p>
      <?= (int)$u['is_banned'] ? '<p class="tag tag-bad">⛔ Đang bị khoá: ' . e($u['ban_reason']) . '</p>' : '<p class="tag tag-ok">Đang hoạt động bình thường</p>' ?>
      <?= (int)$s['failed_week'] >= 5 ? '<p class="tag tag-warn">⚠️ ' . (int)$s['failed_week'] . ' lần nhập sai mật khẩu trong 7 ngày – có thể bị người khác dò mật khẩu</p>' : '' ?>
    </div>
  </div>
  <dl class="meta-list">
    <?= $row('Email', e($u['email']) . ((int)$u['email_verified'] ? ' ✅' : ' <span class="text-bad">(chưa xác minh)</span>')) ?>
    <?= $row('Vai trò', e(ROLES[$u['role']] ?? $u['role'])) ?>
    <?= $row('Là', e(user_type_label($u['user_type']))) ?>
    <?= $row('Lớp', e($u['class_name'] ?: '—')) ?>
    <?= $row('Năm tốt nghiệp', $u['grad_year'] ? (int)$u['grad_year'] : '—') ?>
    <?= $row('Ngày tham gia', fmt_datetime($u['created_at'])) ?>
    <?= $row('Hoạt động gần nhất', $u['last_seen'] ? fmt_datetime($u['last_seen']) . ' (' . time_ago($u['last_seen']) . ')' : '—') ?>
    <?= $row('Số lần đăng nhập', (int)$s['logins'] . ' lần · ' . $ipCount . ' địa chỉ IP') ?>
    <?= $row('Nhận email thông báo', (int)$u['email_notify'] ? 'Có' : 'Không') ?>
    <?= $row('Hiện trong danh bạ cựu HS', (int)$u['show_in_alumni'] ? 'Có' . ((int)$u['is_mentor'] ? ' · mentor' : '') : 'Không') ?>
    <?= $row('Trường ĐH / Nghề nghiệp', e(implode(' · ', array_filter([$u['university'], $u['job'], $u['workplace']])) ?: '—')) ?>
    <?= $row('Liên hệ', e($u['contact'] ?: '—')) ?>
  </dl>
  <div class="ustats">
    <span><b><?= (int)$s['posts'] ?></b> bài viết</span><span><b><?= (int)$s['pcomments'] ?></b> bình luận</span><span><b><?= (int)$s['threads'] ?></b> chủ đề</span>
    <span><b><?= (int)$s['replies'] ?></b> trả lời</span><span><b><?= (int)$s['docs'] ?></b> tài liệu</span><span><b><?= (int)$s['confs'] ?></b> confession</span>
    <span><b><?= (int)$s['reacts'] ?></b> cảm xúc</span><span><b><?= (int)$s['reports_made'] ?></b> báo cáo đã gửi</span><span><b><?= (int)$s['reports_against'] ?></b> lần bị báo cáo</span>
  </div>
  <?php if ($id !== uid()): ?>
  <form method="post" action="/quan-tri/thanh-vien/<?= $id ?>" class="form-actions"><?= csrf_field() ?>
    <span class="inline-form"><select name="role" class="input-xs"><?= options(ROLES, $u['role']) ?></select><button name="action" value="role" class="btn btn-xs btn-ghost">Đổi vai trò</button></span>
    <?= (int)$u['is_banned'] ? '<button name="action" value="unban" class="btn btn-xs btn-ok">Mở khoá</button>' : '<span class="inline-form"><input name="ban_reason" class="input-xs" placeholder="Lý do khoá"><button name="action" value="ban" class="btn btn-xs btn-danger">Khoá tài khoản</button></span>' ?>
    <?= !(int)$u['email_verified'] ? '<button name="action" value="verify" class="btn btn-xs btn-ghost">Xác minh email thủ công</button>' : '' ?>
    <button name="action" value="reset" class="btn btn-xs btn-ghost" data-confirm-click="Tạo mật khẩu tạm mới cho <?= e($u['display_name']) ?>?">Cấp lại mật khẩu</button>
  </form>
  <?php endif; ?>
  <p class="tiny muted">🔒 Mật khẩu được mã hoá một chiều nên không ai xem được, kể cả Quản trị viên. Thông tin trên trang này chỉ dùng để hỗ trợ và bảo vệ học sinh – tuyệt đối giữ bí mật, đặc biệt là người gửi confession.</p>
</section>

<div class="grid-2">
  <section class="card"><h3>💻 Đang đăng nhập trên <?= count($sessions) ?> thiết bị</h3>
    <?php if ($sessions): ?><table class="table small"><thead><tr><th>Từ lúc</th><th>Thiết bị</th><th>IP</th></tr></thead><tbody>
      <?php foreach ($sessions as $x): ?><tr><td><?= fmt_datetime($x['created_at']) ?></td><td><?= e(device_label($x['ua'])) ?></td><td><?= e($x['ip']) ?></td></tr><?php endforeach; ?>
    </tbody></table>
    <?php if ($id !== uid()): ?><form method="post" action="/quan-tri/thanh-vien/<?= $id ?>/dang-xuat-het" data-confirm="Đăng xuất tài khoản này khỏi mọi thiết bị?"><?= csrf_field() ?><button class="btn btn-xs btn-ghost">Đăng xuất khỏi mọi thiết bị</button></form><?php endif; ?>
    <?php else: ?><p class="small muted">Không có phiên đăng nhập nào còn hiệu lực.</p><?php endif; ?>
  </section>
  <section class="card"><h3>🔐 Lịch sử đăng nhập &amp; tài khoản</h3>
    <?php if ($logins): ?><table class="table small"><tbody>
      <?php foreach ($logins as $l): [$ic, $lb] = LOGIN_ACTIONS[$l['action']]; ?><tr class="<?= $l['action'] === 'login_failed' ? 'warn-row' : '' ?>"><td><?= fmt_datetime($l['created_at']) ?></td><td><?= $ic ?> <?= e($lb) ?><div class="muted"><?= e($l['detail'] ?? '') ?></div></td><td><?= e($l['ip']) ?></td></tr><?php endforeach; ?>
    </tbody></table><?php else: ?><p class="small muted">Chưa có dữ liệu (lịch sử đăng nhập được ghi từ bản cập nhật này trở đi).</p><?php endif; ?>
  </section>
</div>

<section class="card"><h3>🕒 Lịch sử hoạt động (<?= count($timeline) ?> mục gần nhất)</h3>
  <?php if ($timeline): ?><ol class="timeline">
    <?php foreach ($timeline as $t): ?><li class="<?= $t['hidden'] ? 'is-hidden' : '' ?>"><span class="tl-ico"><?= $t['icon'] ?></span>
      <div><div class="small"><b><?= e($t['label']) ?></b> · <span class="muted"><?= fmt_datetime($t['time']) ?></span><?= $t['hidden'] ? ' · <span class="tag tag-bad">ẩn/chưa công khai</span>' : '' ?></div>
      <a href="<?= e($t['link']) ?>" target="_blank"><?= e($t['text']) ?></a></div></li><?php endforeach; ?>
  </ol><?php else: ?><p class="small muted">Thành viên này chưa có hoạt động nào.</p><?php endif; ?>
</section>

<section class="card"><h3>🛡️ Thao tác của Ban quản trị với tài khoản này</h3>
  <?php if ($adminActs): ?><table class="table small"><tbody><?php foreach ($adminActs as $a): ?><tr><td><?= fmt_datetime($a['created_at']) ?></td><td><?= $a['username'] ? '@' . e($a['username']) : '—' ?></td><td><?= e($a['action']) ?></td><td><?= e($a['detail']) ?></td></tr><?php endforeach; ?></tbody></table>
  <?php else: ?><p class="small muted">Chưa có.</p><?php endif; ?>
</section>
<?php admin_page('Hồ sơ ' . $u['display_name'], 'users', (string)ob_get_clean());
});

post('/quan-tri/thanh-vien/:id/dang-xuat-het', function () {
    require_admin();
    $u = row('SELECT id, username FROM users WHERE id = ?', [to_int(param('id'))]);
    if (!$u) throw new HttpError(404);
    if ((int)$u['id'] === uid()) throw new HttpError(400, 'Hãy dùng Cài đặt tài khoản để đăng xuất các thiết bị của chính bạn.');
    $n = run('DELETE FROM sessions WHERE user_id = ?', [$u['id']]);
    audit(uid(), 'force_logout', '@' . $u['username'] . ' (' . $n . ' thiết bị)');
    redirect('/quan-tri/thanh-vien/' . $u['id'] . '/ho-so', "Đã đăng xuất @{$u['username']} khỏi $n thiết bị.");
});
