<?php
declare(strict_types=1);

get('/cuu-hoc-sinh', function () {
    $f = ['khoa' => to_int(qs('khoa'), 0), 'q' => mb_substr(qs('q'), 0, 80), 'mentor' => qs('mentor') === '1'];
    $where = ['u.show_in_alumni = 1', 'u.is_banned = 0']; $p = [];
    if ($f['khoa']) { $where[] = 'u.grad_year = ?'; $p[] = $f['khoa']; }
    if ($f['mentor']) $where[] = 'u.is_mentor = 1';
    if (mb_strlen($f['q']) >= 2) { $l = like_escape($f['q']); $where[] = '(u.display_name LIKE ? OR u.job LIKE ? OR u.workplace LIKE ? OR u.university LIKE ?)'; array_push($p, $l, $l, $l, $l); }
    $W = implode(' AND ', $where);
    $total = (int)val("SELECT COUNT(*) FROM users u WHERE $W", $p);
    $pg = paginate($total, 24);
    $people = rows("SELECT u.* FROM users u WHERE $W ORDER BY u.is_mentor DESC, u.grad_year DESC, u.display_name LIMIT ? OFFSET ?", array_merge($p, [$pg['limit'], $pg['offset']]));
    $years = rows('SELECT grad_year, COUNT(*) n FROM users WHERE show_in_alumni = 1 AND grad_year IS NOT NULL AND is_banned = 0 GROUP BY grad_year ORDER BY grad_year DESC');
    $mentors = (int)val('SELECT COUNT(*) FROM users WHERE show_in_alumni = 1 AND is_mentor = 1 AND is_banned = 0');
    $catId = val("SELECT id FROM categories WHERE slug = 'cuu-hoc-sinh'");
    $stories = $catId ? rows('SELECT t.id, t.title, t.reply_count, t.created_at, ' . user_cols('u') . ' FROM threads t LEFT JOIN users u ON u.id = t.user_id WHERE t.category_id = ? AND t.is_hidden = 0 ORDER BY t.last_reply_at DESC LIMIT 8', [(int)$catId]) : [];
    $me = user();
    start(); ?>
<div class="container">
  <?= page_head('🎓 Cựu học sinh', 'Kết nối các thế hệ học trò Tống Duy Tân – tìm bạn cùng khoá, xin lời khuyên chọn ngành, chọn trường từ anh chị đi trước') ?>
  <div class="alumni-banner card">
    <div><strong><?= $total ?></strong> cựu học sinh · <strong><?= $mentors ?></strong> anh chị sẵn sàng tư vấn (mentor)</div>
    <?= !$me ? '<a class="btn btn-sm" href="/dang-ky">Đăng ký với tư cách cựu học sinh</a>' : ((int)$me['show_in_alumni'] ? '<a class="btn btn-sm btn-ghost" href="/tai-khoan#cuu-hoc-sinh">Cập nhật hồ sơ của tôi</a>' : '<a class="btn btn-sm" href="/tai-khoan#cuu-hoc-sinh">Thêm tôi vào danh bạ cựu học sinh</a>') ?>
  </div>
  <div class="grid-2-1">
    <div>
      <form class="card filter-bar" method="get" action="/cuu-hoc-sinh">
        <input type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Tên, ngành nghề, trường ĐH, nơi làm việc…">
        <select name="khoa" data-autosubmit><option value="">Mọi khoá</option><?php foreach ($years as $y): ?><option value="<?= (int)$y['grad_year'] ?>"<?= sel($f['khoa'] === (int)$y['grad_year']) ?>>Khoá <?= (int)$y['grad_year'] ?> (<?= (int)$y['n'] ?>)</option><?php endforeach; ?></select>
        <label class="check inline"><input type="checkbox" name="mentor" value="1"<?= chk($f['mentor']) ?> data-autosubmit> Chỉ mentor</label>
        <button class="btn btn-sm">Lọc</button>
      </form>
      <?php if ($people): ?><div class="alumni-grid"><?php foreach ($people as $p): ?><div class="card alumni-card">
        <div class="alumni-top"><?= avatar($p, 'lg') ?><div><a href="/thanh-vien/<?= e(rawurlencode($p['username'])) ?>"><strong><?= e($p['display_name']) ?></strong></a>
          <div class="small muted"><?= $p['grad_year'] ? 'Khoá ' . (int)$p['grad_year'] : '' ?><?= $p['class_name'] ? ' · ' . e($p['class_name']) : '' ?></div>
          <?= (int)$p['is_mentor'] ? '<span class="tag tag-ok">🤝 Mentor</span>' : '' ?></div></div>
        <?= $p['university'] ? '<p class="small">🎓 ' . e($p['university']) . '</p>' : '' ?>
        <?= ($p['job'] || $p['workplace']) ? '<p class="small">💼 ' . e(implode(' tại ', array_filter([$p['job'], $p['workplace']]))) . '</p>' : '' ?>
        <?= $p['bio'] ? '<p class="small muted clamp-3">' . e($p['bio']) . '</p>' : '' ?>
        <?= $p['contact'] ? ($me ? '<p class="small">📬 ' . e($p['contact']) . '</p>' : '<p class="small muted">📬 <a href="/dang-nhap?next=/cuu-hoc-sinh">Đăng nhập</a> để xem liên hệ</p>') : '' ?>
      </div><?php endforeach; ?></div>
      <?php else: echo empty_state('Chưa có cựu học sinh phù hợp.'); endif; ?>
      <?= pager($pg) ?>
    </div>
    <aside>
      <section class="card"><div class="card-head"><h3>📖 Góc cựu học sinh</h3><a href="/dien-dan/cuu-hoc-sinh">Tất cả →</a></div>
        <?php if ($stories): ?><ul class="thread-mini"><?php foreach ($stories as $t): ?><li><a class="title" href="/chu-de/<?= (int)$t['id'] ?>"><?= e($t['title']) ?></a><div class="small muted"><?= e($t['u_display_name'] ?? '') ?> · <?= (int)$t['reply_count'] ?> trả lời · <?= time_tag($t['created_at']) ?></div></li><?php endforeach; ?></ul>
        <?php else: ?><p class="small muted">Chưa có bài viết.</p><?php endif; ?>
        <a class="btn btn-sm btn-block" href="/dien-dan/cuu-hoc-sinh/moi">Chia sẻ câu chuyện / Tổ chức họp khoá</a>
      </section>
      <section class="card"><h3>Các khoá</h3>
        <div class="chip-list"><?php if ($years): foreach ($years as $y): ?><a class="chip <?= $f['khoa'] === (int)$y['grad_year'] ? 'active' : '' ?>" href="/cuu-hoc-sinh?khoa=<?= (int)$y['grad_year'] ?>"><?= (int)$y['grad_year'] ?> <small><?= (int)$y['n'] ?></small></a><?php endforeach; else: ?><p class="small muted">Chưa có dữ liệu.</p><?php endif; ?></div>
      </section>
    </aside>
  </div>
</div>
<?php end_render(['title' => 'Cựu học sinh', 'active' => 'alumni', 'description' => 'Danh bạ và góc kết nối cựu học sinh THPT Tống Duy Tân: tìm bạn cùng khoá, anh chị mentor tư vấn ngành nghề.']);
});
