<?php
declare(strict_types=1);

const PER_PAGE_THREADS = 20;
const PER_PAGE_REPLIES = 20;

function load_thread($id): ?array {
    return row('SELECT t.*, cat.slug cat_slug, cat.name cat_name, cat.icon cat_icon, ' . user_cols('u') . '
      FROM threads t JOIN categories cat ON cat.id = t.category_id LEFT JOIN users u ON u.id = t.user_id WHERE t.id = ?', [to_int($id)]);
}
function can_edit($ownerId): bool { return user() && ((int)user()['id'] === (int)$ownerId || is_mod()); }
function validate_post(string $title, string $body, bool $needTitle = true): ?string {
    if ($needTitle && mb_strlen($title) < 6) return 'Tiêu đề cần ít nhất 6 ký tự.';
    if (mb_strlen($body) < ($needTitle ? 10 : 2)) return 'Nội dung quá ngắn.';
    $bad = find_banned($title . ' ' . $body);
    if ($bad) return 'Nội dung có từ ngữ không phù hợp (' . implode(', ', $bad) . '). Vui lòng sửa lại.';
    return null;
}
function postable_cats(): array { return rows('SELECT * FROM categories ' . (is_mod() ? '' : 'WHERE mod_only = 0') . ' ORDER BY sort, id'); }

function thread_form(string $action, ?string $catSlug, ?array $cats, array $v, string $error, string $heading): never {
    start(); ?>
<div class="container narrow"><form class="card form" method="post" action="<?= e($action) ?>">
  <h1><?= e($heading) ?></h1>
  <?= flash_box($error) ?>
  <?= csrf_field() ?>
  <?php if ($cats): $opts = []; foreach ($cats as $x) $opts[(string)$x['id']] = $x['icon'] . ' ' . $x['name']; ?>
    <?= field('Chuyên mục', '<select name="category_id">' . options($opts, $v['category_id'] ?? '') . '</select>') ?>
  <?php endif; ?>
  <?= field('Tiêu đề', '<input name="title" required minlength="6" maxlength="150" value="' . e($v['title'] ?? '') . '" placeholder="Tóm tắt ngắn gọn câu hỏi / chủ đề của bạn">') ?>
  <?= field('Nội dung', '<textarea name="body" rows="12" required maxlength="20000" data-counter>' . e($v['body'] ?? '') . '</textarea>', 'Mẹo: dùng **chữ đậm**, dán link để chèn liên kết. Hỏi bài nên ghi rõ môn, lớp và chỗ bạn đang vướng.') ?>
  <div class="form-actions"><button class="btn">Đăng</button><a class="btn btn-ghost" href="/dien-dan<?= $catSlug ? '/' . e($catSlug) : '' ?>">Huỷ</a></div>
</form></div>
<?php end_render(['title' => $heading, 'active' => 'forum', 'status' => $error ? 400 : 200]);
}

get('/dien-dan', function () {
    $cats = rows('SELECT cat.*, (SELECT COUNT(*) FROM threads t WHERE t.category_id = cat.id AND t.is_hidden = 0) threads,
        (SELECT COALESCE(SUM(reply_count),0) FROM threads t WHERE t.category_id = cat.id AND t.is_hidden = 0) replies FROM categories cat ORDER BY sort, id');
    $hot = rows('SELECT t.id, t.title, t.reply_count, t.views, t.like_count, cat.icon cat_icon FROM threads t JOIN categories cat ON cat.id = t.category_id
      WHERE t.is_hidden = 0 AND t.created_at > ? ORDER BY (t.reply_count * 3 + t.like_count * 2 + t.views / 20) DESC LIMIT 6', [time() - 30 * 86400]);
    $unanswered = rows('SELECT t.id, t.title, t.created_at FROM threads t JOIN categories cat ON cat.id = t.category_id
      WHERE t.is_hidden = 0 AND t.reply_count = 0 AND cat.mod_only = 0 ORDER BY t.created_at DESC LIMIT 6');
    start(); ?>
<div class="container">
  <?= page_head('💬 Diễn đàn', 'Hỏi đáp học tập, chia sẻ kinh nghiệm ôn thi, hướng nghiệp và đời sống học đường', '<a class="btn" href="/dien-dan/hoi-dap-hoc-tap/moi">+ Tạo chủ đề</a>') ?>
  <div class="grid-2-1">
    <div class="card p0">
      <?php foreach ($cats as $cat): $l = row('SELECT id, title, last_reply_at FROM threads WHERE category_id = ? AND is_hidden = 0 ORDER BY last_reply_at DESC LIMIT 1', [$cat['id']]); ?>
      <a class="cat-row" href="/dien-dan/<?= e($cat['slug']) ?>">
        <span class="cat-icon"><?= e($cat['icon']) ?></span>
        <span class="cat-main"><strong><?= e($cat['name']) ?></strong><small class="muted"><?= e($cat['description']) ?></small>
          <?= $l ? '<small class="cat-latest">Mới: ' . e(excerpt($l['title'], 60)) . ' · ' . time_tag($l['last_reply_at']) . '</small>' : '' ?></span>
        <span class="cat-stats"><strong><?= (int)$cat['threads'] ?></strong><small>chủ đề</small></span>
        <span class="cat-stats hide-sm"><strong><?= (int)$cat['replies'] ?></strong><small>trả lời</small></span>
      </a>
      <?php endforeach; ?>
    </div>
    <aside>
      <section class="card"><h3>🔥 Nổi bật tháng này</h3>
        <?php if ($hot): ?><ul class="thread-mini"><?php foreach ($hot as $t): ?><li><a class="title" href="/chu-de/<?= (int)$t['id'] ?>"><?= e($t['cat_icon'] . ' ' . $t['title']) ?></a><div class="small muted">💬 <?= (int)$t['reply_count'] ?> · 👁 <?= (int)$t['views'] ?> · ♥ <?= (int)$t['like_count'] ?></div></li><?php endforeach; ?></ul>
        <?php else: ?><p class="muted small">Chưa có.</p><?php endif; ?>
      </section>
      <section class="card"><h3>🙋 Đang chờ trả lời</h3>
        <?php if ($unanswered): ?><ul class="thread-mini"><?php foreach ($unanswered as $t): ?><li><a class="title" href="/chu-de/<?= (int)$t['id'] ?>"><?= e($t['title']) ?></a><div class="small muted"><?= time_tag($t['created_at']) ?></div></li><?php endforeach; ?></ul>
        <?php else: ?><p class="muted small">Tất cả câu hỏi đều đã có trả lời 👏</p><?php endif; ?>
      </section>
    </aside>
  </div>
</div>
<?php end_render(['title' => 'Diễn đàn', 'active' => 'forum']);
});

get('/dien-dan/:slug', function () {
    $cat = row('SELECT * FROM categories WHERE slug = ?', [param('slug')]);
    if (!$cat) throw new HttpError(404);
    $sort = qs('sap-xep');
    $where = 't.category_id = ?' . (is_mod() ? '' : ' AND t.is_hidden = 0');
    if ($sort === 'chua-tra-loi') $where .= ' AND t.reply_count = 0';
    $order = $sort === 'noi-bat' ? '(t.reply_count * 3 + t.like_count * 2) DESC' : ($sort === 'moi-tao' ? 't.created_at DESC' : 't.last_reply_at DESC');
    $pg = paginate((int)val("SELECT COUNT(*) FROM threads t WHERE $where", [$cat['id']]), PER_PAGE_THREADS);
    $threads = rows('SELECT t.*, ' . user_cols('u') . " FROM threads t LEFT JOIN users u ON u.id = t.user_id WHERE $where ORDER BY t.is_pinned DESC, $order LIMIT ? OFFSET ?", [$cat['id'], $pg['limit'], $pg['offset']]);
    $canPost = !(int)$cat['mod_only'] || is_mod();
    $sortLink = fn($key, $label) => '<a class="' . ($sort === $key ? 'active' : '') . '" href="/dien-dan/' . e($cat['slug']) . ($key ? '?sap-xep=' . $key : '') . '">' . e($label) . '</a>';
    start(); ?>
<div class="container">
  <p class="crumbs"><a href="/dien-dan">Diễn đàn</a> › <?= e($cat['name']) ?></p>
  <?= page_head($cat['icon'] . ' ' . $cat['name'], $cat['description'], $canPost ? '<a class="btn" href="/dien-dan/' . e($cat['slug']) . '/moi">+ Tạo chủ đề</a>' : '') ?>
  <div class="tabs"><?= $sortLink('', 'Hoạt động gần đây') . $sortLink('moi-tao', 'Mới tạo') . $sortLink('noi-bat', 'Nổi bật') . $sortLink('chua-tra-loi', 'Chưa trả lời') ?></div>
  <div class="card p0">
    <?php if ($threads): foreach ($threads as $t): ?><div class="thread-row <?= $t['is_hidden'] ? 'is-hidden' : '' ?>">
      <?= avatar(pick_user($t)) ?>
      <div class="thread-main">
        <a class="title" href="/chu-de/<?= (int)$t['id'] ?>"><?= $t['is_pinned'] ? '<span class="pin" title="Ghim">📌</span>' : '' ?><?= $t['is_locked'] ? '<span title="Đã khoá">🔒</span>' : '' ?><?= $t['is_solved'] ? '<span class="tag tag-ok">Đã giải đáp</span>' : '' ?> <?= e($t['title']) ?></a>
        <div class="small muted"><?= user_link(pick_user($t)) ?> · <?= time_tag($t['created_at']) ?><?= $t['is_hidden'] ? ' · [Đã ẩn]' : '' ?></div>
      </div>
      <div class="thread-stats small muted"><span>💬 <?= (int)$t['reply_count'] ?></span><span>👁 <?= (int)$t['views'] ?></span><span class="hide-sm"><?= time_tag($t['last_reply_at']) ?></span></div>
    </div><?php endforeach; else: echo empty_state('Chưa có chủ đề nào trong chuyên mục này.', $canPost ? '<a class="btn btn-sm" href="/dien-dan/' . e($cat['slug']) . '/moi">Mở chủ đề đầu tiên</a>' : ''); endif; ?>
  </div>
  <?= pager($pg) ?>
</div>
<?php end_render(['title' => $cat['name'], 'active' => 'forum', 'description' => $cat['description']]);
});

get('/dien-dan/:slug/moi', function () {
    require_user();
    $cat = row('SELECT * FROM categories WHERE slug = ?', [param('slug')]);
    if (!$cat) throw new HttpError(404);
    thread_form('/dien-dan/' . $cat['slug'] . '/moi', $cat['slug'], postable_cats(), ['category_id' => $cat['id']], '', 'Tạo chủ đề mới');
});
post('/dien-dan/:slug/moi', function () {
    $u = require_user();
    $cat = row('SELECT * FROM categories WHERE id = ?', [to_int(b('category_id'))]) ?: row('SELECT * FROM categories WHERE slug = ?', [param('slug')]);
    if (!$cat) throw new HttpError(404);
    if ((int)$cat['mod_only'] && !is_mod()) throw new HttpError(403, 'Chỉ Ban quản trị được đăng trong chuyên mục này.');
    $v = ['title' => trim_str(b('title'), 150), 'body' => trim_str(b('body'), 20000), 'category_id' => $cat['id']];
    $action = Ctx::$path;
    if ($err = validate_post($v['title'], $v['body'])) thread_form($action, $cat['slug'], postable_cats(), $v, $err, 'Tạo chủ đề mới');
    if (!rate_limit('thread:' . $u['id'], 5, 600)) thread_form($action, $cat['slug'], postable_cats(), $v, 'Bạn tạo chủ đề quá nhanh. Vui lòng chờ vài phút.', 'Tạo chủ đề mới');
    $now = time();
    run('INSERT INTO threads(category_id, user_id, title, body, last_reply_at, created_at) VALUES (?,?,?,?,?,?)', [$cat['id'], $u['id'], $v['title'], $v['body'], $now, $now]);
    redirect('/chu-de/' . last_id(), 'Đã đăng chủ đề.');
});

get('/chu-de/:id', function () {
    $t = load_thread(param('id'));
    if (!$t || ($t['is_hidden'] && !is_mod() && uid() !== (int)$t['user_id'])) throw new HttpError(404);
    run('UPDATE threads SET views = views + 1 WHERE id = ?', [$t['id']]);
    $hidden = is_mod() ? '' : 'AND r.is_hidden = 0';
    $total = (int)val("SELECT COUNT(*) FROM replies r WHERE r.thread_id = ? $hidden", [$t['id']]);
    $pg = paginate($total, PER_PAGE_REPLIES);
    $replies = rows('SELECT r.*, ' . user_cols('u') . " FROM replies r LEFT JOIN users u ON u.id = r.user_id WHERE r.thread_id = ? $hidden ORDER BY r.created_at, r.id LIMIT ? OFFSET ?", [$t['id'], $pg['limit'], $pg['offset']]);
    $liked = [];
    if (user()) foreach (rows("SELECT target_type, target_id FROM likes WHERE user_id = ? AND ((target_type='thread' AND target_id = ?) OR (target_type='reply' AND target_id IN (SELECT id FROM replies WHERE thread_id = ?)))", [uid(), $t['id'], $t['id']]) as $l) $liked[$l['target_type'] . $l['target_id']] = true;
    $author = pick_user($t);
    $canReply = user() && (!$t['is_locked'] || is_mod());
    $own = uid() === (int)$t['user_id'];
    start(); ?>
<div class="container narrow-wide">
  <p class="crumbs"><a href="/dien-dan">Diễn đàn</a> › <a href="/dien-dan/<?= e($t['cat_slug']) ?>"><?= e($t['cat_name']) ?></a></p>
  <article class="card post post-main <?= $t['is_hidden'] ? 'is-hidden' : '' ?>">
    <h1><?= e($t['title']) ?> <?= $t['is_pinned'] ? '<span class="tag">Đã ghim</span>' : '' ?> <?= $t['is_locked'] ? '<span class="tag tag-warn">Đã khoá</span>' : '' ?> <?= $t['is_solved'] ? '<span class="tag tag-ok">Đã giải đáp</span>' : '' ?></h1>
    <div class="post-author"><?= avatar($author) ?><div><?= user_link($author) ?><div class="small muted"><?= $author && $author['class_name'] ? e($author['class_name']) . ' · ' : '' ?><?= fmt_datetime($t['created_at']) ?><?= $t['updated_at'] ? ' · đã sửa' : '' ?> · 👁 <?= (int)$t['views'] + 1 ?></div></div></div>
    <?= $t['is_hidden'] ? '<div class="flash flash-error">Chủ đề này đang bị ẩn khỏi cộng đồng.</div>' : '' ?>
    <div class="prose"><?= format_text($t['body']) ?></div>
    <div class="post-actions">
      <?= like_button('thread', (int)$t['id'], $t['like_count'], isset($liked['thread' . $t['id']])) ?>
      <?php if (can_edit($t['user_id'])): ?><a class="link-muted small" href="/chu-de/<?= (int)$t['id'] ?>/sua">✎ Sửa</a>
        <form class="inline" method="post" action="/chu-de/<?= (int)$t['id'] ?>/xoa" data-confirm="Xoá vĩnh viễn chủ đề này cùng mọi trả lời?"><?= csrf_field() ?><button class="link-btn small">🗑 Xoá</button></form><?php endif; ?>
      <?php if ($own && !is_mod()): ?><form class="inline" method="post" action="/chu-de/<?= (int)$t['id'] ?>/giai-dap"><?= csrf_field() ?><button class="link-btn small"><?= $t['is_solved'] ? '↺ Bỏ đánh dấu đã giải đáp' : '✔ Đánh dấu đã giải đáp' ?></button></form><?php endif; ?>
      <?= user() && !$own ? report_link('thread', (int)$t['id']) : '' ?>
    </div>
    <?php if (is_mod()): $catOpts = []; foreach (rows('SELECT id, name FROM categories ORDER BY sort, id') as $x) $catOpts[(string)$x['id']] = $x['name']; ?>
    <form class="mod-bar" method="post" action="/chu-de/<?= (int)$t['id'] ?>/dieu-hanh"><?= csrf_field() ?>
      <span class="small">Điều hành:</span>
      <button name="action" value="<?= $t['is_pinned'] ? 'unpin' : 'pin' ?>" class="btn btn-xs btn-ghost"><?= $t['is_pinned'] ? 'Bỏ ghim' : 'Ghim' ?></button>
      <button name="action" value="<?= $t['is_locked'] ? 'unlock' : 'lock' ?>" class="btn btn-xs btn-ghost"><?= $t['is_locked'] ? 'Mở khoá' : 'Khoá' ?></button>
      <button name="action" value="<?= $t['is_hidden'] ? 'unhide' : 'hide' ?>" class="btn btn-xs btn-ghost"><?= $t['is_hidden'] ? 'Hiện' : 'Ẩn' ?></button>
      <button name="action" value="<?= $t['is_solved'] ? 'unsolve' : 'solve' ?>" class="btn btn-xs btn-ghost"><?= $t['is_solved'] ? 'Bỏ đã giải đáp' : 'Đã giải đáp' ?></button>
      <select name="category_id" class="input-xs"><?= options($catOpts, (string)$t['category_id']) ?></select>
      <button name="action" value="move" class="btn btn-xs btn-ghost">Chuyển mục</button>
    </form><?php endif; ?>
  </article>

  <h2 class="section-title"><?= $total ?> trả lời</h2>
  <?php foreach ($replies as $i => $rp): $ru = pick_user($rp); ?>
  <article class="card post reply <?= $rp['is_hidden'] ? 'is-hidden' : '' ?>" id="tl-<?= (int)$rp['id'] ?>">
    <div class="post-author"><?= avatar($ru, 'sm') ?><div><?= user_link($ru) ?><?= (int)$rp['user_id'] === (int)$t['user_id'] && $rp['user_id'] ? '<span class="badge">Chủ đề</span>' : '' ?><div class="small muted"><a href="#tl-<?= (int)$rp['id'] ?>">#<?= $pg['offset'] + $i + 1 ?></a> · <?= fmt_datetime($rp['created_at']) ?><?= $rp['updated_at'] ? ' · đã sửa' : '' ?><?= $rp['is_hidden'] ? ' · [Đã ẩn]' : '' ?></div></div></div>
    <div class="prose"><?= format_text($rp['body']) ?></div>
    <div class="post-actions">
      <?= like_button('reply', (int)$rp['id'], $rp['like_count'], isset($liked['reply' . $rp['id']])) ?>
      <?php if (can_edit($rp['user_id'])): ?><a class="link-muted small" href="/tra-loi/<?= (int)$rp['id'] ?>/sua">✎ Sửa</a>
        <form class="inline" method="post" action="/tra-loi/<?= (int)$rp['id'] ?>/xoa" data-confirm="Xoá trả lời này?"><?= csrf_field() ?><button class="link-btn small">🗑 Xoá</button></form><?php endif; ?>
      <?php if (is_mod()): ?><form class="inline" method="post" action="/tra-loi/<?= (int)$rp['id'] ?>/an"><?= csrf_field() ?><button class="link-btn small"><?= $rp['is_hidden'] ? '👁 Hiện' : '🚫 Ẩn' ?></button></form><?php endif; ?>
      <?= user() && uid() !== (int)$rp['user_id'] ? report_link('reply', (int)$rp['id']) : '' ?>
    </div>
  </article>
  <?php endforeach; ?>
  <?= pager($pg) ?>

  <?php if ($canReply): ?>
  <form class="card form reply-form" method="post" action="/chu-de/<?= (int)$t['id'] ?>/tra-loi" id="tra-loi"><?= csrf_field() ?><h3>Viết trả lời</h3>
    <textarea name="body" rows="6" required maxlength="10000" placeholder="Chia sẻ câu trả lời, lời giải hoặc ý kiến của bạn…" data-counter></textarea>
    <div class="form-actions"><button class="btn">Gửi trả lời</button><small class="muted">Hãy lịch sự và tôn trọng mọi người 💙</small></div>
  </form>
  <?php elseif ($t['is_locked']): ?><div class="card center muted">🔒 Chủ đề đã bị khoá, không thể trả lời thêm.</div>
  <?php else: ?><div class="card center"><a href="/dang-nhap?next=/chu-de/<?= (int)$t['id'] ?>">Đăng nhập</a> để tham gia thảo luận.</div><?php endif; ?>
</div>
<?php end_render(['title' => $t['title'], 'active' => 'forum', 'description' => excerpt($t['body'], 160)]);
});

post('/chu-de/:id/tra-loi', function () {
    $u = require_user();
    $t = load_thread(param('id'));
    if (!$t || ($t['is_hidden'] && !is_mod())) throw new HttpError(404);
    if ($t['is_locked'] && !is_mod()) throw new HttpError(403, 'Chủ đề đã bị khoá.');
    $body = trim_str(b('body'), 10000);
    $back = '/chu-de/' . $t['id'] . '#tra-loi';
    if ($err = validate_post('', $body, false)) redirect($back, $err, 'error');
    if (!rate_limit('reply:' . $u['id'], 15, 300)) redirect($back, 'Bạn trả lời quá nhanh, vui lòng chờ một chút.', 'error');
    $now = time();
    $id = tx(function () use ($t, $u, $body, $now) {
        run('INSERT INTO replies(thread_id, user_id, body, created_at) VALUES (?,?,?,?)', [$t['id'], $u['id'], $body, $now]);
        $id = last_id();
        run('UPDATE threads SET reply_count = reply_count + 1, last_reply_at = ? WHERE id = ?', [$now, $t['id']]);
        return $id;
    });
    $count = (int)val('SELECT COUNT(*) FROM replies WHERE thread_id = ? AND is_hidden = 0', [$t['id']]);
    $page = (int)ceil($count / PER_PAGE_REPLIES);
    $link = '/chu-de/' . $t['id'] . ($page > 1 ? '?trang=' . $page : '') . '#tl-' . $id;
    if ($t['user_id'] && (int)$t['user_id'] !== (int)$u['id']) notify((int)$t['user_id'], $u['display_name'] . ' đã trả lời chủ đề “' . excerpt($t['title'], 60) . '”', $link);
    redirect($link, 'Đã gửi trả lời.');
});

get('/chu-de/:id/sua', function () {
    require_user();
    $t = load_thread(param('id'));
    if (!$t) throw new HttpError(404);
    if (!can_edit($t['user_id'])) throw new HttpError(403);
    thread_form('/chu-de/' . $t['id'] . '/sua', $t['cat_slug'], null, $t, '', 'Sửa chủ đề');
});
post('/chu-de/:id/sua', function () {
    require_user();
    $t = load_thread(param('id'));
    if (!$t) throw new HttpError(404);
    if (!can_edit($t['user_id'])) throw new HttpError(403);
    $v = ['title' => trim_str(b('title'), 150), 'body' => trim_str(b('body'), 20000)];
    if ($err = validate_post($v['title'], $v['body'])) thread_form(Ctx::$path, $t['cat_slug'], null, $v, $err, 'Sửa chủ đề');
    run('UPDATE threads SET title = ?, body = ?, updated_at = ? WHERE id = ?', [$v['title'], $v['body'], time(), $t['id']]);
    if (uid() !== (int)$t['user_id']) audit(uid(), 'edit_thread', '#' . $t['id']);
    redirect('/chu-de/' . $t['id'], 'Đã lưu thay đổi.');
});
post('/chu-de/:id/xoa', function () {
    require_user();
    $t = load_thread(param('id'));
    if (!$t) throw new HttpError(404);
    if (!can_edit($t['user_id'])) throw new HttpError(403);
    tx(function () use ($t) {
        run("DELETE FROM likes WHERE (target_type='reply' AND target_id IN (SELECT id FROM replies WHERE thread_id = ?)) OR (target_type='thread' AND target_id = ?)", [$t['id'], $t['id']]);
        run('DELETE FROM threads WHERE id = ?', [$t['id']]);
    });
    if (uid() !== (int)$t['user_id']) {
        audit(uid(), 'delete_thread', '#' . $t['id'] . ' ' . $t['title']);
        notify($t['user_id'] ? (int)$t['user_id'] : null, 'Chủ đề “' . excerpt($t['title'], 60) . '” của bạn đã bị Ban quản trị gỡ do vi phạm nội quy.', '/noi-quy');
    }
    redirect('/dien-dan/' . $t['cat_slug'], 'Đã xoá chủ đề.');
});
post('/chu-de/:id/giai-dap', function () {
    require_user();
    $t = load_thread(param('id'));
    if (!$t) throw new HttpError(404);
    if (!can_edit($t['user_id'])) throw new HttpError(403);
    run('UPDATE threads SET is_solved = 1 - is_solved WHERE id = ?', [$t['id']]);
    redirect('/chu-de/' . $t['id']);
});
post('/chu-de/:id/dieu-hanh', function () {
    require_mod();
    $t = load_thread(param('id'));
    if (!$t) throw new HttpError(404);
    $a = b('action');
    $map = ['pin' => 'is_pinned = 1', 'unpin' => 'is_pinned = 0', 'lock' => 'is_locked = 1', 'unlock' => 'is_locked = 0', 'hide' => 'is_hidden = 1', 'unhide' => 'is_hidden = 0', 'solve' => 'is_solved = 1', 'unsolve' => 'is_solved = 0'];
    if (isset($map[$a])) run("UPDATE threads SET {$map[$a]} WHERE id = ?", [$t['id']]);
    elseif ($a === 'move') {
        $cid = val('SELECT id FROM categories WHERE id = ?', [to_int(b('category_id'))]);
        if ($cid) run('UPDATE threads SET category_id = ? WHERE id = ?', [(int)$cid, $t['id']]);
    } else throw new HttpError(400);
    audit(uid(), 'thread_' . $a, '#' . $t['id'] . ' ' . $t['title']);
    if ($a === 'hide' && $t['user_id']) notify((int)$t['user_id'], 'Chủ đề “' . excerpt($t['title'], 60) . '” của bạn đã bị ẩn do vi phạm nội quy.', '/noi-quy');
    redirect('/chu-de/' . $t['id'], 'Đã cập nhật.');
});

function load_reply(): array {
    $rp = row('SELECT * FROM replies WHERE id = ?', [to_int(param('id'))]);
    if (!$rp) throw new HttpError(404);
    return $rp;
}
get('/tra-loi/:id/sua', function () {
    require_user();
    $rp = load_reply();
    if (!can_edit($rp['user_id'])) throw new HttpError(403);
    render('<div class="container narrow"><form class="card form" method="post" action="/tra-loi/' . (int)$rp['id'] . '/sua"><h1>Sửa trả lời</h1>' . csrf_field()
        . '<textarea name="body" rows="10" required maxlength="10000" data-counter>' . e($rp['body']) . '</textarea>'
        . '<div class="form-actions"><button class="btn">Lưu</button><a class="btn btn-ghost" href="/chu-de/' . (int)$rp['thread_id'] . '">Huỷ</a></div></form></div>', ['title' => 'Sửa trả lời', 'active' => 'forum']);
});
post('/tra-loi/:id/sua', function () {
    require_user();
    $rp = load_reply();
    if (!can_edit($rp['user_id'])) throw new HttpError(403);
    $body = trim_str(b('body'), 10000);
    if ($err = validate_post('', $body, false)) back('/chu-de/' . $rp['thread_id'], $err, 'error');
    run('UPDATE replies SET body = ?, updated_at = ? WHERE id = ?', [$body, time(), $rp['id']]);
    redirect('/chu-de/' . $rp['thread_id'] . '#tl-' . $rp['id'], 'Đã lưu.');
});
post('/tra-loi/:id/xoa', function () {
    require_user();
    $rp = load_reply();
    if (!can_edit($rp['user_id'])) throw new HttpError(403);
    tx(function () use ($rp) {
        run("DELETE FROM likes WHERE target_type='reply' AND target_id = ?", [$rp['id']]);
        run('DELETE FROM replies WHERE id = ?', [$rp['id']]);
        if (!$rp['is_hidden']) run('UPDATE threads SET reply_count = GREATEST(0, CAST(reply_count AS SIGNED) - 1) WHERE id = ?', [$rp['thread_id']]);
    });
    if (uid() !== (int)$rp['user_id']) audit(uid(), 'delete_reply', '#' . $rp['id'] . ' trong chủ đề #' . $rp['thread_id']);
    redirect('/chu-de/' . $rp['thread_id'], 'Đã xoá trả lời.');
});
post('/tra-loi/:id/an', function () {
    require_mod();
    $rp = load_reply();
    tx(function () use ($rp) {
        run('UPDATE replies SET is_hidden = 1 - is_hidden WHERE id = ?', [$rp['id']]);
        run('UPDATE threads SET reply_count = GREATEST(0, CAST(reply_count AS SIGNED) ' . ($rp['is_hidden'] ? '+' : '-') . ' 1) WHERE id = ?', [$rp['thread_id']]);
    });
    audit(uid(), $rp['is_hidden'] ? 'unhide_reply' : 'hide_reply', '#' . $rp['id']);
    redirect('/chu-de/' . $rp['thread_id'] . '#tl-' . $rp['id'], 'Đã cập nhật.');
});
