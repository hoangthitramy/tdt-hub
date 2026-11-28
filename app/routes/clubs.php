<?php
declare(strict_types=1);

function load_club(): array {
    $club = row('SELECT * FROM clubs WHERE slug = ?', [param('slug')]);
    if (!$club || (!(int)$club['is_active'] && !is_mod())) throw new HttpError(404);
    return $club;
}
function club_membership(array $club): ?array { return user() ? row('SELECT * FROM club_members WHERE club_id = ? AND user_id = ?', [$club['id'], uid()]) : null; }
function can_manage_club(array $club): bool {
    if (is_mod()) return true;
    $m = club_membership($club);
    return $m && $m['role'] === 'leader' && $m['status'] === 'approved';
}

get('/cau-lac-bo', function () {
    $clubs = rows("SELECT cl.*, (SELECT COUNT(*) FROM club_members m WHERE m.club_id = cl.id AND m.status = 'approved') members FROM clubs cl WHERE cl.is_active = 1 ORDER BY cl.category, cl.name");
    $mine = [];
    if (user()) foreach (rows('SELECT club_id, status, role FROM club_members WHERE user_id = ?', [uid()]) as $m) $mine[$m['club_id']] = $m;
    $groups = [];
    foreach ($clubs as $cl) $groups[$cl['category'] ?: 'Khác'][] = $cl;
    start(); ?>
<div class="container">
  <?= page_head('🎨 Câu lạc bộ', 'Tìm một câu lạc bộ hợp với bạn – học thuật, thể thao, nghệ thuật, tình nguyện…', is_mod() ? '<a class="btn btn-sm" href="/quan-tri/cau-lac-bo/moi">+ Thêm CLB</a>' : '') ?>
  <?php if (!$groups) echo empty_state('Chưa có câu lạc bộ nào.'); ?>
  <?php foreach ($groups as $g => $list): ?><h2 class="section-title"><?= e($g) ?></h2>
  <div class="club-grid"><?php foreach ($list as $cl): $m = $mine[$cl['id']] ?? null; ?>
    <a class="club-card card" href="/cau-lac-bo/<?= e($cl['slug']) ?>">
      <span class="club-icon big" style="background:<?= e($cl['color'] ?: '#2563eb') ?>"><?= e($cl['icon'] ?: '★') ?></span>
      <strong><?= e($cl['name']) ?></strong>
      <p class="small muted"><?= e($cl['short_desc']) ?></p>
      <span class="small">👥 <?= (int)$cl['members'] ?> thành viên <?= $m ? '· <span class="tag ' . ($m['status'] === 'approved' ? 'tag-ok' : 'tag-warn') . '">' . ($m['status'] === 'approved' ? ($m['role'] === 'leader' ? 'Chủ nhiệm' : 'Đã tham gia') : 'Chờ duyệt') . '</span>' : '' ?></span>
    </a><?php endforeach; ?></div>
  <?php endforeach; ?>
</div>
<?php end_render(['title' => 'Câu lạc bộ', 'active' => 'clubs']);
});

get('/cau-lac-bo/:slug', function () {
    $club = load_club();
    $m = club_membership($club);
    $manage = can_manage_club($club);
    $members = rows("SELECT m.role AS mrole, m.created_at joined, u.id, u.username, u.display_name, u.role, u.user_type, u.class_name, u.grad_year, u.avatar
      FROM club_members m JOIN users u ON u.id = m.user_id WHERE m.club_id = ? AND m.status = 'approved' ORDER BY m.role = 'leader' DESC, m.created_at", [$club['id']]);
    $pending = $manage ? rows("SELECT m.note, m.created_at, u.id, u.username, u.display_name, u.class_name, u.user_type, u.role, u.grad_year, u.avatar FROM club_members m JOIN users u ON u.id = m.user_id
      WHERE m.club_id = ? AND m.status = 'pending' ORDER BY m.created_at", [$club['id']]) : [];
    $posts = rows('SELECT p.*, ' . user_cols('u') . ' FROM club_posts p LEFT JOIN users u ON u.id = p.user_id WHERE p.club_id = ? ORDER BY p.created_at DESC LIMIT 20', [$club['id']]);
    $leaders = array_filter($members, fn($x) => $x['mrole'] === 'leader');
    $color = e($club['color'] ?: '#2563eb');
    $slug = e($club['slug']);
    start(); ?>
<div class="container">
  <p class="crumbs"><a href="/cau-lac-bo">Câu lạc bộ</a> › <?= e($club['name']) ?></p>
  <section class="club-hero card" style="--club:<?= $color ?>">
    <span class="club-icon huge" style="background:<?= $color ?>"><?= e($club['icon'] ?: '★') ?></span>
    <div class="club-hero-text">
      <h1><?= e($club['name']) ?></h1><p><?= e($club['short_desc']) ?></p>
      <p class="small muted">👥 <?= count($members) ?> thành viên<?= $club['meeting_time'] ? ' · 🕒 ' . e($club['meeting_time']) : '' ?><?= $club['category'] ? ' · ' . e($club['category']) : '' ?></p>
    </div>
    <div class="club-hero-act">
      <?php if (!user()): ?><a class="btn" href="/dang-nhap?next=/cau-lac-bo/<?= $slug ?>">Đăng nhập để tham gia</a>
      <?php elseif ($m): ?><span class="tag <?= $m['status'] === 'approved' ? 'tag-ok' : 'tag-warn' ?>"><?= $m['status'] === 'approved' ? ($m['role'] === 'leader' ? 'Bạn là chủ nhiệm' : 'Bạn đã là thành viên') : 'Đang chờ duyệt' ?></span>
        <form method="post" action="/cau-lac-bo/<?= $slug ?>/roi" data-confirm="Bạn chắc chắn muốn rời / huỷ đăng ký CLB?"><?= csrf_field() ?><button class="link-btn small"><?= $m['status'] === 'approved' ? 'Rời CLB' : 'Huỷ đăng ký' ?></button></form>
      <?php elseif ((int)$club['open_join']): ?><details class="join-box"><summary class="btn">+ Đăng ký tham gia</summary>
        <form method="post" action="/cau-lac-bo/<?= $slug ?>/tham-gia" class="form"><?= csrf_field() ?>
          <textarea name="note" rows="3" maxlength="500" placeholder="Giới thiệu ngắn: lớp, sở thích, lý do muốn tham gia…"></textarea>
          <button class="btn btn-sm">Gửi đăng ký</button></form></details>
      <?php else: ?><span class="muted small">CLB tạm ngừng nhận thành viên</span><?php endif; ?>
      <?= is_mod() ? '<a class="link-muted small" href="/quan-tri/cau-lac-bo/' . (int)$club['id'] . '/sua">⚙ Sửa thông tin CLB</a>' : '' ?>
    </div>
  </section>

  <div class="grid-2-1">
    <div>
      <section class="card"><h2>Giới thiệu</h2><div class="prose"><?= format_text($club['description'] ?: $club['short_desc']) ?></div>
        <?= $club['contact'] ? '<p class="small"><strong>Liên hệ:</strong> ' . e($club['contact']) . '</p>' : '' ?></section>

      <?php if ($manage && $pending): ?><section class="card highlight"><h2>📝 Đơn đăng ký chờ duyệt (<?= count($pending) ?>)</h2>
        <ul class="req-list"><?php foreach ($pending as $p): ?><li>
          <div><?= user_link($p, true) ?> <small class="muted"><?= e($p['class_name'] ?: user_type_label($p['user_type'])) ?> · <?= time_tag($p['created_at']) ?></small><?= $p['note'] ? '<p class="small">“' . e($p['note']) . '”</p>' : '' ?></div>
          <form method="post" action="/cau-lac-bo/<?= $slug ?>/thanh-vien" class="inline"><?= csrf_field() ?><input type="hidden" name="user_id" value="<?= (int)$p['id'] ?>">
            <button name="action" value="approve" class="btn btn-xs btn-ok">Duyệt</button><button name="action" value="reject" class="btn btn-xs btn-ghost">Từ chối</button></form>
        </li><?php endforeach; ?></ul></section><?php endif; ?>

      <section class="card">
        <div class="card-head"><h2>📰 Hoạt động của CLB</h2></div>
        <?php if ($manage): ?><details class="post-box"><summary class="btn btn-sm btn-ghost">+ Đăng tin hoạt động</summary>
          <form method="post" action="/cau-lac-bo/<?= $slug ?>/bai-viet" class="form"><?= csrf_field() ?>
            <input name="title" required maxlength="150" placeholder="Tiêu đề (VD: Lịch sinh hoạt tháng 12)">
            <textarea name="body" rows="5" required maxlength="10000" placeholder="Nội dung"></textarea>
            <button class="btn btn-sm">Đăng</button></form></details><?php endif; ?>
        <?php if ($posts): foreach ($posts as $p): ?><article class="club-post">
          <h3><?= e($p['title']) ?></h3><div class="small muted"><?= user_link(pick_user($p)) ?> · <?= fmt_date($p['created_at']) ?>
            <?= $manage ? ' · <form class="inline" method="post" action="/cau-lac-bo/' . $slug . '/bai-viet/' . (int)$p['id'] . '/xoa" data-confirm="Xoá bài này?">' . csrf_field() . '<button class="link-btn small">Xoá</button></form>' : '' ?></div>
          <div class="prose"><?= format_text($p['body']) ?></div></article>
        <?php endforeach; else: ?><p class="muted">Chưa có tin hoạt động.</p><?php endif; ?>
      </section>
    </div>
    <aside>
      <section class="card"><h3>Ban chủ nhiệm</h3>
        <?php if ($leaders): ?><ul class="user-list"><?php foreach ($leaders as $x): ?><li><?= user_link($x, true) ?></li><?php endforeach; ?></ul><?php else: ?><p class="small muted">Chưa cập nhật.</p><?php endif; ?>
      </section>
      <section class="card"><h3>Thành viên (<?= count($members) ?>)</h3>
        <?php if ($members): ?><ul class="user-list"><?php foreach (array_slice($members, 0, 60) as $x): ?><li><?= user_link($x, true) ?> <small class="muted"><?= e($x['class_name'] ?? '') ?></small>
          <?php if ($manage && (int)$x['id'] !== uid()): ?><form method="post" action="/cau-lac-bo/<?= $slug ?>/thanh-vien" class="inline member-tools"><?= csrf_field() ?><input type="hidden" name="user_id" value="<?= (int)$x['id'] ?>">
            <?= $x['mrole'] === 'leader' ? '<button name="action" value="unleader" class="link-btn small" title="Bỏ quyền chủ nhiệm">↓</button>' : '<button name="action" value="leader" class="link-btn small" title="Đặt làm chủ nhiệm">★</button>' ?>
            <button name="action" value="kick" class="link-btn small" title="Mời ra khỏi CLB">✕</button></form><?php endif; ?></li><?php endforeach; ?></ul>
        <?php else: ?><p class="small muted">Hãy là thành viên đầu tiên!</p><?php endif; ?>
      </section>
    </aside>
  </div>
</div>
<?php end_render(['title' => $club['name'], 'active' => 'clubs', 'description' => $club['short_desc']]);
});

post('/cau-lac-bo/:slug/tham-gia', function () {
    $u = require_user();
    $club = load_club();
    $link = '/cau-lac-bo/' . $club['slug'];
    if (!(int)$club['open_join']) back($link, 'CLB đang tạm ngừng nhận thành viên.', 'error');
    if (club_membership($club)) redirect($link);
    if (!rate_limit('join:' . $u['id'], 10, 3600)) throw new HttpError(429);
    run('INSERT INTO club_members(club_id, user_id, role, status, note, created_at) VALUES (?,?,?,?,?,?)', [$club['id'], $u['id'], 'member', 'pending', trim_str(b('note'), 500), time()]);
    foreach (rows("SELECT user_id FROM club_members WHERE club_id = ? AND role = 'leader' AND status = 'approved'", [$club['id']]) as $l) notify((int)$l['user_id'], $u['display_name'] . ' đăng ký tham gia ' . $club['name'], $link);
    redirect($link, 'Đã gửi đăng ký! Ban chủ nhiệm CLB sẽ duyệt sớm.');
});
post('/cau-lac-bo/:slug/roi', function () {
    require_user(false);
    $club = load_club();
    run('DELETE FROM club_members WHERE club_id = ? AND user_id = ?', [$club['id'], uid()]);
    redirect('/cau-lac-bo/' . $club['slug'], 'Đã cập nhật.');
});
post('/cau-lac-bo/:slug/thanh-vien', function () {
    require_user();
    $club = load_club();
    if (!can_manage_club($club)) throw new HttpError(403);
    $id = to_int(b('user_id'));
    if (!row('SELECT 1 FROM club_members WHERE club_id = ? AND user_id = ?', [$club['id'], $id])) throw new HttpError(404);
    $a = b('action');
    $link = '/cau-lac-bo/' . $club['slug'];
    switch ($a) {
        case 'approve': run("UPDATE club_members SET status = 'approved' WHERE club_id = ? AND user_id = ?", [$club['id'], $id]); notify($id, '🎉 Bạn đã được duyệt vào ' . $club['name'] . '!', $link); break;
        case 'reject': run('DELETE FROM club_members WHERE club_id = ? AND user_id = ?', [$club['id'], $id]); notify($id, 'Đơn đăng ký ' . $club['name'] . ' của bạn chưa được chấp nhận.', $link); break;
        case 'kick': run('DELETE FROM club_members WHERE club_id = ? AND user_id = ?', [$club['id'], $id]); break;
        case 'leader': run("UPDATE club_members SET role = 'leader', status = 'approved' WHERE club_id = ? AND user_id = ?", [$club['id'], $id]); notify($id, 'Bạn được giao vai trò chủ nhiệm ' . $club['name'] . '.', $link); break;
        case 'unleader': run("UPDATE club_members SET role = 'member' WHERE club_id = ? AND user_id = ?", [$club['id'], $id]); break;
        default: throw new HttpError(400);
    }
    audit(uid(), 'club_member_' . $a, $club['name'] . ' – user #' . $id);
    redirect($link, 'Đã cập nhật thành viên.');
});
post('/cau-lac-bo/:slug/bai-viet', function () {
    $u = require_user();
    $club = load_club();
    if (!can_manage_club($club)) throw new HttpError(403);
    $link = '/cau-lac-bo/' . $club['slug'];
    $title = trim_str(b('title'), 150); $body = trim_str(b('body'), 10000);
    if (mb_strlen($title) < 3 || mb_strlen($body) < 5) back($link, 'Vui lòng nhập tiêu đề và nội dung.', 'error');
    if (find_banned($title . ' ' . $body)) back($link, 'Nội dung có từ ngữ không phù hợp.', 'error');
    run('INSERT INTO club_posts(club_id, user_id, title, body, created_at) VALUES (?,?,?,?,?)', [$club['id'], $u['id'], $title, $body, time()]);
    foreach (rows("SELECT user_id FROM club_members WHERE club_id = ? AND status = 'approved' AND user_id != ?", [$club['id'], $u['id']]) as $m) notify((int)$m['user_id'], $club['name'] . ': ' . excerpt($title, 70), $link);
    redirect($link, 'Đã đăng tin.');
});
post('/cau-lac-bo/:slug/bai-viet/:id/xoa', function () {
    require_user();
    $club = load_club();
    if (!can_manage_club($club)) throw new HttpError(403);
    run('DELETE FROM club_posts WHERE id = ? AND club_id = ?', [to_int(param('id')), $club['id']]);
    redirect('/cau-lac-bo/' . $club['slug'], 'Đã xoá.');
});
