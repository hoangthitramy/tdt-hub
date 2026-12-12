<?php
declare(strict_types=1);

function track_code(): string {
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $s = '';
    for ($i = 0; $i < 8; $i++) $s .= $chars[random_int(0, strlen($chars) - 1)];
    return substr($s, 0, 4) . '-' . substr($s, 4);
}
function support_box(): string {
    return '<div class="card support-card"><h3>💛 Bạn không đơn độc</h3><p>Có vẻ bạn đang trải qua điều gì đó rất khó khăn. Hãy nói chuyện với thầy cô chủ nhiệm, phòng tư vấn học đường, người thân tin cậy – hoặc gọi ngay
      <strong>Tổng đài quốc gia bảo vệ trẻ em 111</strong> (miễn phí, 24/7). Nếu đang gặp nguy hiểm, gọi <strong>115</strong>.</p><a class="small" href="/ho-tro">Xem thêm nơi hỗ trợ →</a></div>';
}
function conf_card(array $f, string $prefix, bool $full = false, bool $liked = false): string {
    $long = !$full && mb_strlen($f['body']) > 600;
    $body = $full ? $f['body'] : ($long ? mb_substr($f['body'], 0, 600) . '…' : $f['body']);
    $n = (int)$f['number'];
    return '<article class="card conf-card" id="cf-' . $n . '"><header><a class="conf-num" href="/confession/' . $n . '">#' . e($prefix . $n) . '</a>'
        . ($f['tag'] ? '<a class="tag" href="/confession?the=' . e(rawurlencode($f['tag'])) . '">' . e($f['tag']) . '</a>' : '')
        . '<span class="small muted">' . time_tag($f['approved_at']) . '</span></header>'
        . '<div class="prose ' . ($long ? 'clamp' : '') . '">' . format_text($body) . '</div>'
        . ($long ? '<a class="small" href="/confession/' . $n . '">Đọc tiếp →</a>' : '')
        . '<footer>' . like_button('confession', (int)$f['id'], $f['like_count'], $liked) . '<a class="small link-muted" href="/confession/' . $n . '#binh-luan">💬 ' . (int)$f['comment_count'] . ' bình luận</a>'
        . (user() ? report_link('confession', (int)$f['id']) : '') . '</footer></article>';
}

get('/confession', function () {
    $tag = in_array(qs('the'), CONF_TAGS, true) ? qs('the') : '';
    $sort = qs('sap-xep');
    $where = "status = 'approved'" . ($tag ? ' AND tag = ?' : '');
    $p = $tag ? [$tag] : [];
    $pg = paginate((int)val("SELECT COUNT(*) FROM confessions WHERE $where", $p), 15);
    $order = $sort === 'hot' ? '(like_count + comment_count * 2) DESC, approved_at DESC' : 'approved_at DESC';
    $list = rows("SELECT * FROM confessions WHERE $where ORDER BY $order LIMIT ? OFFSET ?", array_merge($p, [$pg['limit'], $pg['offset']]));
    $liked = [];
    if (user()) foreach (rows("SELECT target_id FROM likes WHERE user_id = ? AND target_type = 'confession'", [uid()]) as $x) $liked[(int)$x['target_id']] = true;
    $prefix = setting('confession_prefix');
    $tagLink = function ($t) use ($sort) { $q = []; if ($t) $q['the'] = $t; if ($sort) $q['sap-xep'] = $sort; $s = http_build_query($q); return e('/confession' . ($s ? '?' . $s : '')); };
    start(); ?>
<div class="container narrow-wide">
  <section class="conf-hero card">
    <div><h1>💌 Confession Tống Duy Tân</h1><p>Góc tâm sự ẩn danh – nói điều bạn chưa dám nói. Mọi confession đều được Ban quản trị đọc và duyệt trước khi đăng.</p></div>
    <div class="conf-hero-act"><a class="btn btn-conf" href="/confession/gui">✍️ Gửi confession</a><a class="small" href="/confession/tra-cuu">Tra cứu bài đã gửi</a></div>
  </section>
  <div class="filter-row">
    <div class="chip-scroll" role="tablist" aria-label="Chủ đề">
      <a class="chip <?= !$tag ? 'active' : '' ?>" href="<?= $tagLink('') ?>">Tất cả</a>
      <?php foreach (CONF_TAGS as $t): ?><a class="chip <?= $tag === $t ? 'active' : '' ?>" href="<?= $tagLink($t) ?>"><?= e($t) ?></a><?php endforeach; ?>
    </div>
    <div class="seg" role="group" aria-label="Sắp xếp">
      <a class="<?= $sort !== 'hot' ? 'on' : '' ?>" href="/confession<?= $tag ? '?the=' . e(rawurlencode($tag)) : '' ?>">Mới nhất</a>
      <a class="<?= $sort === 'hot' ? 'on' : '' ?>" href="/confession?sap-xep=hot<?= $tag ? '&amp;the=' . e(rawurlencode($tag)) : '' ?>">🔥 Nổi bật</a>
    </div>
  </div>
  <?= $list ? implode('', array_map(fn($f) => conf_card($f, $prefix, false, isset($liked[(int)$f['id']])), $list)) : empty_state('Chưa có confession nào.', '<a class="btn btn-sm btn-conf" href="/confession/gui">Gửi confession đầu tiên</a>') ?>
  <?= pager($pg) ?>
</div>
<?php end_render(['title' => 'Confession', 'active' => 'confession', 'description' => 'Góc tâm sự ẩn danh của học sinh THPT Tống Duy Tân – mọi bài viết đều được kiểm duyệt.']);
});

function conf_submit_form(array $v = [], string $error = ''): never {
    if (setting('confession_require_login') === '1') require_user();
    start(); ?>
<div class="container narrow"><form class="card form" method="post" action="/confession/gui">
  <h1>✍️ Gửi confession ẩn danh</h1>
  <ul class="small muted tips">
    <li>Danh tính của bạn <strong>không hiển thị</strong> với các thành viên khác. Riêng Quản trị viên xem được người gửi (nếu bạn đã đăng nhập) để xử lý khi có vi phạm.</li>
    <li>Không nêu họ tên đầy đủ, số điện thoại, ảnh hay thông tin riêng của người khác.</li>
    <li>Không xúc phạm, bôi nhọ, bắt nạt bất kỳ ai. Bài vi phạm sẽ không được duyệt.</li>
    <li>Sau khi gửi, bạn nhận được <strong>mã tra cứu</strong> để theo dõi trạng thái duyệt.</li>
  </ul>
  <?= flash_box($error) ?>
  <?= csrf_field() ?>
  <input type="text" name="website" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
  <?= field('Chủ đề', '<select name="tag">' . options(CONF_TAGS, $v['tag'] ?? 'Tâm sự') . '</select>') ?>
  <?= field('Nội dung *', '<textarea name="body" rows="10" required minlength="20" maxlength="5000" data-counter placeholder="Viết điều bạn muốn chia sẻ…">' . e($v['body'] ?? '') . '</textarea>') ?>
  <?= field('Muốn được hỗ trợ riêng? (không bắt buộc)', '<input name="contact_note" maxlength="200" value="' . e($v['contact_note'] ?? '') . '" placeholder="Để lại cách liên lạc nếu bạn muốn thầy cô / BQT liên hệ giúp đỡ">', 'Thông tin này chỉ Quản trị viên xem được và không bao giờ được đăng công khai.') ?>
  <label class="check"><input type="checkbox" name="agree" value="1" required> Tôi đã đọc <a href="/noi-quy" target="_blank">Nội quy</a> và chịu trách nhiệm về nội dung mình gửi.</label>
  <div class="form-actions"><button class="btn btn-conf">Gửi confession</button><a class="btn btn-ghost" href="/confession">Huỷ</a></div>
</form></div>
<?php end_render(['title' => 'Gửi confession', 'active' => 'confession', 'status' => $error ? 400 : 200]);
}
get('/confession/gui', fn() => conf_submit_form());
post('/confession/gui', function () {
    if (setting('confession_require_login') === '1') require_user();
    if (b('website') !== '') redirect('/confession');
    $v = ['body' => trim_str(b('body'), 5000), 'tag' => in_array(b('tag'), CONF_TAGS, true) ? b('tag') : 'Khác', 'contact_note' => trim_str(b('contact_note'), 200)];
    if (mb_strlen($v['body']) < 20) conf_submit_form($v, 'Nội dung cần ít nhất 20 ký tự.');
    if (b('agree') !== '1') conf_submit_form($v, 'Vui lòng xác nhận đã đọc nội quy.');
    $key = user() ? 'u' . uid() : 'ip' . Ctx::$ip;
    if (!rate_limit('conf:' . $key, 5, 3600)) conf_submit_form($v, 'Bạn đã gửi khá nhiều confession. Vui lòng quay lại sau ' . rate_wait('conf:' . $key, 3600) . ' nhé.');
    if (!rate_limit('conf-day:' . $key, 15, 86400)) conf_submit_form($v, 'Hôm nay bạn đã gửi nhiều confession rồi. Hẹn bạn ngày mai nhé.');
    $bad = find_banned($v['body']);
    if ($bad) conf_submit_form($v, 'Nội dung có từ ngữ không phù hợp (' . implode(', ', $bad) . '). Bạn vui lòng sửa lại nhé.');
    $sensitive = is_sensitive($v['body']) || is_sensitive($v['contact_note']);
    $flags = [];
    if (has_personal_info($v['body'])) $flags[] = 'Có thể chứa SĐT/email';
    if ($sensitive) $flags[] = 'Nội dung nhạy cảm – cần quan tâm';
    do { $code = track_code(); } while (val('SELECT 1 FROM confessions WHERE track_code = ?', [$code]));
    run('INSERT INTO confessions(body, tag, author_id, ip_hash, track_code, is_sensitive, flagged_words, contact_note, created_at) VALUES (?,?,?,?,?,?,?,?,?)',
        [$v['body'], $v['tag'], uid(), ip_hash(Ctx::$ip), $code, $sensitive ? 1 : 0, $flags ? implode('; ', $flags) : null, $v['contact_note'] ?: null, time()]);
    if ($sensitive) {
        // Báo ngay cho Ban quản trị (kèm email) để kịp thời hỗ trợ học sinh
        foreach (rows("SELECT id FROM users WHERE role IN ('admin','mod') AND is_banned = 0") as $a) notify((int)$a['id'], '⚠️ Có confession nhạy cảm (có thể liên quan khủng hoảng tâm lý / bắt nạt) cần được quan tâm sớm.', '/quan-tri/confession');
    }
    start(); ?>
<div class="container narrow">
  <div class="card center">
    <div class="big-emoji">💌</div>
    <h1>Đã gửi confession!</h1>
    <p>Bài của bạn đang chờ Ban quản trị duyệt. Hãy lưu lại mã tra cứu dưới đây để kiểm tra trạng thái:</p>
    <div class="track-code" data-copy="<?= e($code) ?>" title="Bấm để sao chép"><?= e($code) ?></div>
    <p class="small muted">Mã này chỉ hiển thị một lần. Ai có mã đều có thể xem trạng thái bài viết, vì vậy đừng chia sẻ mã.</p>
    <p><a class="btn" href="/confession/tra-cuu?ma=<?= e($code) ?>">Tra cứu ngay</a> <a class="btn btn-ghost" href="/confession">Về trang Confession</a></p>
  </div>
  <?= $sensitive ? support_box() : '' ?>
</div>
<?php end_render(['title' => 'Đã gửi confession', 'active' => 'confession']);
});

get('/confession/tra-cuu', function () {
    $code = mb_substr(strtoupper(qs('ma')), 0, 12);
    $f = null; $tried = false;
    if ($code !== '') {
        $tried = true;
        if (!rate_limit('track:' . Ctx::$ip, 120, 3600)) throw new HttpError(429);
        $f = row('SELECT number, status, reject_reason, created_at, approved_at FROM confessions WHERE track_code = ?', [$code]);
    }
    $prefix = setting('confession_prefix');
    $st = $f ? ['pending' => '⏳ Đang chờ duyệt', 'approved' => '✅ Đã được đăng', 'rejected' => '❌ Không được duyệt'][$f['status']] : '';
    start(); ?>
<div class="container narrow">
  <form class="card form" method="get" action="/confession/tra-cuu">
    <h1>🔎 Tra cứu confession</h1>
    <p class="muted">Nhập mã tra cứu bạn nhận được sau khi gửi bài.</p>
    <div class="inline-form"><input name="ma" value="<?= e($code) ?>" placeholder="VD: K7F2-9QXD" required maxlength="12" autocomplete="off"><button class="btn">Tra cứu</button></div>
  </form>
  <?php if ($tried): if ($f): ?><div class="card">
    <h2><?= e($st) ?></h2>
    <p class="small muted">Gửi lúc <?= fmt_datetime($f['created_at']) ?></p>
    <?= $f['status'] === 'approved' ? '<p>Bài đăng: <a href="/confession/' . (int)$f['number'] . '">#' . e($prefix . $f['number']) . '</a> (' . fmt_datetime($f['approved_at']) . ')</p>' : '' ?>
    <?= $f['status'] === 'rejected' && $f['reject_reason'] ? '<p>Lý do: ' . e($f['reject_reason']) . '</p>' : '' ?>
  </div><?php else: ?><div class="flash flash-error">Không tìm thấy confession với mã này.</div><?php endif; endif; ?>
</div>
<?php end_render(['title' => 'Tra cứu confession', 'active' => 'confession']);
});

get('/confession/:num', function () {
    $f = row("SELECT * FROM confessions WHERE number = ? AND status = 'approved'", [to_int(param('num'))]);
    if (!$f) throw new HttpError(404);
    $prefix = setting('confession_prefix');
    $comments = rows('SELECT cc.*, ' . user_cols('u') . ' FROM confession_comments cc LEFT JOIN users u ON u.id = cc.user_id WHERE cc.confession_id = ? ' . (is_mod() ? '' : 'AND cc.is_hidden = 0') . ' ORDER BY cc.created_at, cc.id', [$f['id']]);
    $liked = user() && val("SELECT 1 FROM likes WHERE user_id = ? AND target_type='confession' AND target_id = ?", [uid(), $f['id']]);
    $prev = val("SELECT number FROM confessions WHERE status='approved' AND number < ? ORDER BY number DESC LIMIT 1", [$f['number']]);
    $next = val("SELECT number FROM confessions WHERE status='approved' AND number > ? ORDER BY number LIMIT 1", [$f['number']]);
    $visible = count(array_filter($comments, fn($x) => !$x['is_hidden']));
    $n = (int)$f['number'];
    start(); ?>
<div class="container narrow-wide">
  <p class="crumbs"><a href="/confession">Confession</a> › #<?= e($prefix . $n) ?></p>
  <?= conf_card($f, $prefix, true, (bool)$liked) ?>
  <?= $f['is_sensitive'] ? support_box() : '' ?>
  <nav class="prev-next"><?= $prev ? '<a href="/confession/' . (int)$prev . '">‹ #' . e($prefix . $prev) . '</a>' : '<span></span>' ?><?= $next ? '<a href="/confession/' . (int)$next . '">#' . e($prefix . $next) . ' ›</a>' : '' ?></nav>
  <section class="card" id="binh-luan">
    <h2>Bình luận (<?= $visible ?>)</h2>
    <?php if ($comments): ?><ul class="comment-list"><?php foreach ($comments as $cm): ?><li class="<?= $cm['is_hidden'] ? 'is-hidden' : '' ?>" id="bl-<?= (int)$cm['id'] ?>">
      <div class="small"><?= $cm['is_anonymous'] ? '<strong>🙈 Người ẩn danh</strong>' : user_link(pick_user($cm)) ?>
        <?= $f['author_id'] && (int)$cm['user_id'] === (int)$f['author_id'] ? '<span class="badge">Tác giả</span>' : '' ?>
        <span class="muted">· <?= time_tag($cm['created_at']) ?></span><?= $cm['is_hidden'] ? ' <span class="tag tag-bad">Đã ẩn</span>' : '' ?>
        <?= is_admin() && $cm['is_anonymous'] && $cm['u_id'] ? ' <span class="muted">(QTV thấy: @' . e($cm['u_username']) . ')</span>' : '' ?></div>
      <div class="prose"><?= format_text($cm['body']) ?></div>
      <div class="post-actions">
        <?php if (user() && (uid() === (int)$cm['user_id'] || is_mod())): ?><form class="inline" method="post" action="/binh-luan/<?= (int)$cm['id'] ?>/xoa" data-confirm="Xoá bình luận?"><?= csrf_field() ?><button class="link-btn small">Xoá</button></form><?php endif; ?>
        <?php if (is_mod()): ?><form class="inline" method="post" action="/binh-luan/<?= (int)$cm['id'] ?>/an"><?= csrf_field() ?><button class="link-btn small"><?= $cm['is_hidden'] ? 'Hiện' : 'Ẩn' ?></button></form><?php endif; ?>
        <?= user() && uid() !== (int)$cm['user_id'] ? report_link('comment', (int)$cm['id']) : '' ?>
      </div></li><?php endforeach; ?></ul>
    <?php else: ?><p class="muted">Chưa có bình luận. Hãy gửi lời động viên đầu tiên 💙</p><?php endif; ?>
    <?php if (user()): ?><form class="form" method="post" action="/confession/<?= $n ?>/binh-luan"><?= csrf_field() ?>
      <textarea name="body" rows="3" required maxlength="2000" placeholder="Viết bình luận tích cực, tôn trọng…"></textarea>
      <div class="form-actions"><label class="check"><input type="checkbox" name="anon" value="1" checked> Bình luận ẩn danh</label><button class="btn btn-sm">Gửi</button></div>
    </form><?php else: ?><p class="center"><a href="/dang-nhap?next=/confession/<?= $n ?>">Đăng nhập</a> để bình luận.</p><?php endif; ?>
  </section>
</div>
<?php end_render(['title' => '#' . $prefix . $n, 'active' => 'confession', 'description' => excerpt($f['body'], 160)]);
});

post('/confession/:num/binh-luan', function () {
    $u = require_user();
    $f = row("SELECT * FROM confessions WHERE number = ? AND status = 'approved'", [to_int(param('num'))]);
    if (!$f) throw new HttpError(404);
    $body = trim_str(b('body'), 2000);
    $back = '/confession/' . $f['number'] . '#binh-luan';
    if (mb_strlen($body) < 2) redirect($back, 'Bình luận quá ngắn.', 'error');
    if (find_banned($body)) redirect($back, 'Bình luận có từ ngữ không phù hợp.', 'error');
    if (!rate_limit('ccomment:' . $u['id'], 10, 300)) redirect($back, 'Bạn bình luận quá nhanh.', 'error');
    $id = tx(function () use ($f, $u, $body) {
        run('INSERT INTO confession_comments(confession_id, user_id, body, is_anonymous, created_at) VALUES (?,?,?,?,?)', [$f['id'], $u['id'], $body, b('anon') === '1' ? 1 : 0, time()]);
        $id = last_id();
        run('UPDATE confessions SET comment_count = comment_count + 1 WHERE id = ?', [$f['id']]);
        return $id;
    });
    if ($f['author_id'] && (int)$f['author_id'] !== (int)$u['id']) notify((int)$f['author_id'], 'Confession #' . setting('confession_prefix') . $f['number'] . ' của bạn có bình luận mới.', '/confession/' . $f['number'] . '#bl-' . $id);
    redirect('/confession/' . $f['number'] . '#bl-' . $id, 'Đã gửi bình luận.');
});

function load_comment(): array {
    $cm = row('SELECT cc.*, cf.number FROM confession_comments cc JOIN confessions cf ON cf.id = cc.confession_id WHERE cc.id = ?', [to_int(param('id'))]);
    if (!$cm) throw new HttpError(404);
    return $cm;
}
post('/binh-luan/:id/xoa', function () {
    require_user(false);
    $cm = load_comment();
    if (!(is_mod() || uid() === (int)$cm['user_id'])) throw new HttpError(403);
    tx(function () use ($cm) {
        run('DELETE FROM confession_comments WHERE id = ?', [$cm['id']]);
        if (!$cm['is_hidden']) run('UPDATE confessions SET comment_count = GREATEST(0, CAST(comment_count AS SIGNED) - 1) WHERE id = ?', [$cm['confession_id']]);
    });
    if (uid() !== (int)$cm['user_id']) audit(uid(), 'delete_comment', '#' . $cm['id']);
    redirect('/confession/' . $cm['number'] . '#binh-luan', 'Đã xoá bình luận.');
});
post('/binh-luan/:id/an', function () {
    require_mod();
    $cm = load_comment();
    tx(function () use ($cm) {
        run('UPDATE confession_comments SET is_hidden = 1 - is_hidden WHERE id = ?', [$cm['id']]);
        run('UPDATE confessions SET comment_count = GREATEST(0, CAST(comment_count AS SIGNED) ' . ($cm['is_hidden'] ? '+' : '-') . ' 1) WHERE id = ?', [$cm['confession_id']]);
    });
    audit(uid(), $cm['is_hidden'] ? 'unhide_comment' : 'hide_comment', '#' . $cm['id']);
    redirect('/confession/' . $cm['number'] . '#bl-' . $cm['id'], 'Đã cập nhật.');
});
