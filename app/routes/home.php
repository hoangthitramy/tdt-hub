<?php
declare(strict_types=1);

const LIKE_TABLES = ['thread' => 'threads', 'reply' => 'replies', 'document' => 'documents', 'confession' => 'confessions'];
const REPORT_TYPES = ['thread' => 'Chủ đề', 'reply' => 'Bình luận diễn đàn', 'document' => 'Tài liệu', 'confession' => 'Confession', 'comment' => 'Bình luận confession', 'user' => 'Thành viên', 'post' => 'Bài viết', 'pcomment' => 'Bình luận bài viết'];
function kind_label(?string $k): string { return ['news' => 'Tin tức', 'event' => 'Sự kiện', 'exam' => 'Thi cử'][$k] ?? 'Tin tức'; }

get('/', function () {
    if (user()) feed_page();
    $news = rows('SELECT * FROM announcements ORDER BY is_pinned DESC, created_at DESC LIMIT 4');
    $threads = rows('SELECT t.id, t.title, t.reply_count, t.last_reply_at, t.created_at, cat.name cat_name, cat.slug cat_slug, cat.icon cat_icon, ' . user_cols('u') . '
      FROM threads t JOIN categories cat ON cat.id = t.category_id LEFT JOIN users u ON u.id = t.user_id WHERE t.is_hidden = 0 ORDER BY t.last_reply_at DESC LIMIT 6');
    $docs = rows("SELECT id, title, subject, grade, doc_type, downloads, created_at FROM documents WHERE status='approved' ORDER BY created_at DESC LIMIT 6");
    $confs = rows("SELECT id, number, body, tag, like_count, comment_count, approved_at FROM confessions WHERE status='approved' ORDER BY approved_at DESC LIMIT 3");
    $clubs = rows("SELECT cl.*, (SELECT COUNT(*) FROM club_members m WHERE m.club_id = cl.id AND m.status='approved') members FROM clubs cl WHERE is_active = 1 ORDER BY members DESC, name LIMIT 8");
    $s = row("SELECT (SELECT COUNT(*) FROM users WHERE is_banned=0) users, (SELECT COUNT(*) FROM threads WHERE is_hidden=0) threads,
      (SELECT COUNT(*) FROM documents WHERE status='approved') docs, (SELECT COUNT(*) FROM users WHERE user_type='alumni') alumni");
    $prefix = setting('confession_prefix');
    start(); ?>
<section class="land-hero">
  <div class="land-in">
    <div class="land-copy">
      <span class="land-badge"><img src="/public/img/logo.png" alt="" width="22" height="19"> <?= e(setting('school_name')) ?></span>
      <h1>Cộng đồng học sinh<br><span class="accent-text">THPT Tống Duy Tân</span></h1>
      <p class="land-lead">Do học sinh lập ra, cho học sinh: cùng hỏi đáp, chia sẻ tài liệu ôn thi, sinh hoạt câu lạc bộ và kết nối các thế hệ cựu học sinh – trong một không gian an toàn, có kiểm duyệt.</p>
      <p class="land-note">Trang cộng đồng độc lập, không phải website chính thức của nhà trường.</p>
      <div class="land-cta">
        <a class="btn btn-lg" href="/dang-ky">Tạo tài khoản</a>
        <a class="btn btn-ghost btn-lg" href="/dang-nhap">Đăng nhập</a>
      </div>
      <ul class="land-proof">
        <li><b><?= (int)$s['users'] ?></b> thành viên</li><li><b><?= (int)$s['docs'] ?></b> tài liệu</li><li><b><?= (int)$s['threads'] ?></b> câu hỏi</li><li><b><?= (int)$s['alumni'] ?></b> cựu học sinh</li>
      </ul>
    </div>
    <div class="land-side">
      <div class="xp-count" data-countdown="<?= e(setting('exam_date')) ?>"><div class="xp-label"><?= icon('clock', 16) ?><?= e(setting('exam_label')) ?></div>
        <div class="xp-num"><b data-cd="d">–</b><small>ngày</small><b data-cd="h">–</b><small>giờ</small><b data-cd="m">–</b><small>phút</small><b data-cd="s">–</b><small>giây</small></div>
        <div class="xp-foot">Ngày thi dự kiến: <?= e(vn_date(setting('exam_date'))) ?></div></div>
    </div>
  </div>
</section>

<section class="container land-sec">
  <h2 class="sec-title">Các chuyên mục</h2>
  <div class="bento">
    <a class="bento-item" href="/dang-ky"><span><?= icon('image', 22) ?></span><b>Bảng tin học sinh</b><small>Đăng ảnh, clip, bình chọn, thả cảm xúc và bình luận cùng bạn bè.</small></a>
    <a class="bento-item" href="/dien-dan"><span><?= icon('forum', 22) ?></span><b>Hỏi đáp bài tập</b><small>Vướng bài nào hỏi bài đó – bạn bè và thầy cô cùng giải đáp.</small></a>
    <a class="bento-item" href="/tai-lieu"><span><?= icon('book', 22) ?></span><b>Kho tài liệu ôn thi</b><small>Đề thi thử, chuyên đề, sơ đồ tư duy theo từng môn, đã kiểm duyệt.</small></a>
    <a class="bento-item" href="/cau-lac-bo"><span><?= icon('grid', 22) ?></span><b>Câu lạc bộ</b><small>Tìm CLB hợp với bạn và đăng ký tham gia chỉ với một nút bấm.</small></a>
    <a class="bento-item" href="/cuu-hoc-sinh"><span><?= icon('cap', 22) ?></span><b>Cựu học sinh</b><small>Hỏi anh chị khoá trước về ngành học, trường đại học, nghề nghiệp.</small></a>
    <a class="bento-item" href="/confession"><span><?= icon('mail', 22) ?></span><b>Confession ẩn danh</b><small>Nói điều chưa dám nói – bài được duyệt trước khi đăng.</small></a>
  </div>
</section>

<section class="container land-sec">
  <div class="land-grid">
    <div class="card">
      <div class="card-head"><h2>Bảng tin cộng đồng</h2><a href="/tin-tuc">Tất cả →</a></div>
      <?php if ($news): ?><ul class="news-list"><?php foreach ($news as $n): ?><li>
        <a href="/tin-tuc/<?= (int)$n['id'] ?>"><span class="tag tag-<?= e($n['kind']) ?>"><?= e(kind_label($n['kind'])) ?></span><?= $n['is_pinned'] ? '<span class="pin">📌</span>' : '' ?> <?= e($n['title']) ?></a>
        <small class="muted"><?= $n['event_date'] ? e(vn_date($n['event_date'])) . ' · ' : '' ?><?= fmt_date($n['created_at']) ?></small></li><?php endforeach; ?></ul>
      <?php else: echo empty_state('Chưa có tin tức nào.'); endif; ?>
    </div>
    <div class="card">
      <div class="card-head"><h2>🙋 Câu hỏi mới</h2><a href="/dien-dan">Diễn đàn →</a></div>
      <?php if ($threads): ?><ul class="thread-mini"><?php foreach ($threads as $t): ?><li>
        <a class="title" href="/chu-de/<?= (int)$t['id'] ?>"><?= e($t['title']) ?></a>
        <div class="meta small muted"><?= e($t['cat_icon'] . ' ' . $t['cat_name']) ?> · <?= (int)$t['reply_count'] ?> trả lời · <?= time_tag($t['last_reply_at']) ?></div>
      </li><?php endforeach; ?></ul>
      <?php else: echo empty_state('Chưa có câu hỏi nào. Hãy là người mở đầu!'); endif; ?>
    </div>
  </div>
  <?php if ($docs): ?><div class="card"><div class="card-head"><h2>📚 Tài liệu mới</h2><a href="/tai-lieu">Kho tài liệu →</a></div><div class="doc-grid"><?= implode('', array_map('doc_card', $docs)) ?></div></div><?php endif; ?>
</section>

<section class="container land-sec">
  <div class="safe-box">
    <div><h2>🛡️ An toàn cho học sinh</h2>
      <ul><li>Confession và tài liệu được Ban quản trị <b>duyệt trước khi đăng</b>.</li><li>Bộ lọc từ ngữ thô tục, nút <b>Báo cáo</b> trên mọi bài viết, danh tính người báo cáo được giữ kín.</li>
        <li>Bảng tin chỉ thành viên đã xác minh email mới xem được.</li><li>Gặp chuyện buồn, bị bắt nạt? Gọi <b>Tổng đài 111</b> (miễn phí, 24/7) hoặc nói với thầy cô.</li></ul></div>
    <a class="btn btn-lg" href="/dang-ky">Tạo tài khoản</a>
  </div>
</section>
<?php end_render(['active' => 'home']);
});

// ------------------------------------------------------------------ Tin tức
get('/tin-tuc', function () {
    $pg = paginate((int)val('SELECT COUNT(*) FROM announcements'), 15);
    $items = rows('SELECT * FROM announcements ORDER BY is_pinned DESC, created_at DESC LIMIT ? OFFSET ?', [$pg['limit'], $pg['offset']]);
    start(); ?>
<div class="container narrow"><?= page_head('Bảng tin cộng đồng', 'Thông báo, sự kiện do Ban quản trị và học sinh tổng hợp – không phải thông báo chính thức của nhà trường', (setting('school_official_url') ? '<a class="btn btn-sm btn-ghost" href="' . e(setting('school_official_url')) . '" target="_blank" rel="noopener">Kênh chính thức của trường ↗</a> ' : '') . (is_mod() ? '<a class="btn btn-sm" href="/quan-tri/tin-tuc/moi">+ Đăng tin</a>' : '')) ?>
<?php if ($items): foreach ($items as $n): ?><article class="card news-item">
  <div class="small muted"><span class="tag tag-<?= e($n['kind']) ?>"><?= e(kind_label($n['kind'])) ?></span> <?= $n['is_pinned'] ? '📌 Ghim · ' : '' ?><?= fmt_date($n['created_at']) ?><?= $n['event_date'] ? ' · 🗓 Diễn ra: <strong>' . e(vn_date($n['event_date'])) . '</strong>' : '' ?></div>
  <h2><a href="/tin-tuc/<?= (int)$n['id'] ?>"><?= e($n['title']) ?></a></h2><p><?= e(excerpt($n['body'], 260)) ?></p></article>
<?php endforeach; else: echo empty_state('Chưa có tin tức.'); endif; ?>
<?= pager($pg) ?></div>
<?php end_render(['title' => 'Bảng tin cộng đồng']);
});
get('/tin-tuc/:id', function () {
    $n = row('SELECT a.*, ' . user_cols('u') . ' FROM announcements a LEFT JOIN users u ON u.id = a.user_id WHERE a.id = ?', [to_int(param('id'))]);
    if (!$n) throw new HttpError(404);
    start(); ?>
<div class="container narrow"><article class="card article">
  <p class="small muted"><a href="/tin-tuc">← Bảng tin</a> · <span class="tag tag-<?= e($n['kind']) ?>"><?= e(kind_label($n['kind'])) ?></span> · <?= fmt_date($n['created_at']) ?> · <?= $n['u_id'] ? user_link(pick_user($n)) : 'Ban quản trị' ?></p>
  <h1><?= e($n['title']) ?></h1>
  <?= $n['event_date'] ? '<p class="event-date">🗓 Thời gian: <strong>' . e(vn_date($n['event_date'])) . '</strong></p>' : '' ?>
  <div class="prose"><?= format_text($n['body']) ?></div>
  <?= is_mod() ? '<p><a class="btn btn-sm btn-ghost" href="/quan-tri/tin-tuc/' . (int)$n['id'] . '/sua">Sửa tin</a></p>' : '' ?>
</article></div>
<?php end_render(['title' => $n['title'], 'description' => excerpt($n['body'], 160)]);
});

// ------------------------------------------------------------------ Trang tĩnh
function static_page(string $title, string $key): never {
    render('<div class="container narrow"><article class="card article"><h1>' . e($title) . '</h1><div class="prose">' . format_text(setting($key)) . '</div></article></div>', ['title' => $title]);
}
// ------------------------------------------------------------------ Cài ứng dụng (PWA)
get('/cai-ung-dung', function () {
    $h = '<div class="container narrow"><article class="card article install-page">
      <div class="install-hero"><img src="/public/img/icon-192.png" alt="" width="72" height="72"><div><h1>Cài ' . e(brand()) . ' lên điện thoại</h1>
      <p class="muted">Dùng như một ứng dụng thật: biểu tượng riêng trên màn hình chính, mở toàn màn hình, không cần vào trình duyệt. Miễn phí, nhẹ, không cần tải từ kho ứng dụng.</p></div></div>
      <div class="install-now" data-install-wrap hidden><button type="button" class="btn" data-install-now>' . icon('download', 18) . ' Cài ngay</button><span class="muted">Trình duyệt của bạn hỗ trợ cài trực tiếp.</span></div>
      <p class="install-done" data-install-done hidden>' . icon('check', 18) . ' Bạn đang mở ' . e(brand()) . ' dưới dạng ứng dụng.</p>
      <div class="install-steps">
        <section><h2>' . icon('phone', 20) . ' Android (Chrome)</h2><ol>
          <li>Mở <strong>' . e(preg_replace('#^https?://#', '', site_url())) . '</strong> bằng Chrome.</li>
          <li>Bấm nút <strong>Cài ngay</strong> ở trên, hoặc chạm dấu <strong>⋮</strong> góc phải → <strong>Cài đặt ứng dụng</strong> / <strong>Thêm vào màn hình chính</strong>.</li>
          <li>Xác nhận <strong>Cài đặt</strong>. Biểu tượng TDT Hub sẽ xuất hiện trên màn hình chính.</li></ol></section>
        <section><h2>' . icon('phone', 20) . ' iPhone / iPad (Safari)</h2><ol>
          <li>Mở trang web bằng <strong>Safari</strong> (trên iOS chỉ Safari cài được).</li>
          <li>Chạm nút <strong>Chia sẻ</strong> (ô vuông có mũi tên lên) ở thanh dưới.</li>
          <li>Kéo xuống chọn <strong>Thêm vào MH chính</strong> → <strong>Thêm</strong>.</li></ol></section>
        <section><h2>' . icon('grid', 20) . ' Máy tính (Chrome, Edge)</h2><ol>
          <li>Bấm biểu tượng <strong>cài đặt</strong> (màn hình có mũi tên) ở cuối thanh địa chỉ.</li>
          <li>Chọn <strong>Cài đặt</strong>. Ứng dụng mở trong cửa sổ riêng, ghim được lên thanh tác vụ.</li></ol></section>
      </div>
      <p class="muted small">Ứng dụng luôn tự cập nhật bản mới nhất. Muốn gỡ: nhấn giữ biểu tượng → Gỡ / Xoá như ứng dụng bình thường.</p>
    </article></div>';
    render($h, ['title' => 'Cài ứng dụng', 'desc' => 'Cài TDT Hub lên điện thoại Android, iPhone hoặc máy tính.']);
});

get('/gioi-thieu', fn() => static_page('Giới thiệu', 'about'));
get('/noi-quy', fn() => static_page('Nội quy cộng đồng', 'rules'));
get('/quyen-rieng-tu', fn() => static_page('Chính sách quyền riêng tư', 'privacy'));
get('/ho-tro', function () {
    render('<div class="container narrow"><article class="card article support-page">
      <h1>💛 Bạn không đơn độc</h1>
      <p>Nếu bạn đang buồn bã kéo dài, bị bắt nạt, bị bạo lực, hoặc có ý nghĩ làm hại bản thân – hãy tìm người để nói chuyện ngay hôm nay. Chia sẻ không phải là yếu đuối.</p>
      <div class="help-grid">
        <div class="help-item"><strong>📞 Tổng đài quốc gia bảo vệ trẻ em – 111</strong><span>Miễn phí, hoạt động 24/7, dành cho trẻ em và người dưới 18 tuổi.</span></div>
        <div class="help-item"><strong>🚑 Cấp cứu – 115</strong><span>Khi có nguy hiểm đến tính mạng, hãy gọi ngay.</span></div>
        <div class="help-item"><strong>👮 Công an – 113</strong><span>Khi bị đe doạ, bạo lực hoặc gặp nguy hiểm.</span></div>
        <div class="help-item"><strong>🏫 Thầy cô chủ nhiệm / Phòng tư vấn học đường</strong><span>Các thầy cô luôn sẵn sàng lắng nghe và giữ kín chuyện của em.</span></div>
      </div>
      <p>Bạn cũng có thể gửi confession – Ban quản trị sẽ đọc và có thể liên hệ thầy cô hỗ trợ nếu bạn để lại cách liên lạc.</p>
    </article></div>', ['title' => 'Cần giúp đỡ?']);
});

// ------------------------------------------------------------------ Tìm kiếm
get('/tim-kiem', function () {
    $q = mb_substr(qs('q'), 0, 100);
    $threads = $docs = $confs = $users = $posts = [];
    if (mb_strlen($q) >= 2) {
        $like = like_escape($q);
        $threads = rows('SELECT t.id, t.title, t.body, t.reply_count, t.created_at, cat.name cat_name FROM threads t JOIN categories cat ON cat.id = t.category_id
          WHERE t.is_hidden = 0 AND (t.title LIKE ? OR t.body LIKE ?) ORDER BY t.last_reply_at DESC LIMIT 20', [$like, $like]);
        $docs = rows("SELECT id, title, subject, grade, doc_type, downloads, created_at FROM documents WHERE status='approved' AND (title LIKE ? OR description LIKE ? OR subject LIKE ?) ORDER BY downloads DESC LIMIT 12", [$like, $like, $like]);
        $confs = rows("SELECT number, body, approved_at FROM confessions WHERE status='approved' AND body LIKE ? ORDER BY approved_at DESC LIMIT 10", [$like]);
        if (user()) $posts = rows('SELECT p.id, p.body, p.created_at, ' . user_cols('u') . ' FROM posts p LEFT JOIN users u ON u.id = p.user_id WHERE p.is_hidden = 0 AND p.body LIKE ? ORDER BY p.id DESC LIMIT 10', [$like]);
        $users = rows('SELECT id, username, display_name, role, user_type, grad_year, class_name, avatar FROM users WHERE is_banned=0 AND (display_name LIKE ? OR username LIKE ?) LIMIT 12', [$like, $like]);
    }
    $prefix = setting('confession_prefix');
    $none = mb_strlen($q) >= 2 && !$posts && !$threads && !$docs && !$confs && !$users;
    start(); ?>
<div class="container narrow">
  <?= page_head('🔎 Tìm kiếm') ?>
  <form class="card search-big" method="get" action="/tim-kiem"><input type="search" name="q" value="<?= e($q) ?>" placeholder="Nhập từ khoá: tên tài liệu, chủ đề, thành viên…" autofocus minlength="2"><button class="btn">Tìm</button></form>
  <?= ($q !== '' && mb_strlen($q) < 2) ? '<p class="muted">Nhập ít nhất 2 ký tự.</p>' : '' ?>
  <?= $none ? empty_state('Không tìm thấy kết quả cho “' . $q . '”.') : '' ?>
  <?php if ($users): ?><section class="card"><h2>Mọi người</h2><ul class="user-list"><?php foreach ($users as $u): ?><li><?= user_link($u, true) ?> <small class="muted"><?= e(user_type_label($u['user_type']) . ($u['class_name'] ? ' · ' . $u['class_name'] : '')) ?></small></li><?php endforeach; ?></ul></section><?php $users = []; endif; ?>
  <?php if ($posts): ?><section class="card"><h2>Bài viết (<?= count($posts) ?>)</h2><ul class="thread-mini"><?php foreach ($posts as $p): ?><li><a class="title" href="/bai-viet/<?= (int)$p['id'] ?>"><?= e(excerpt($p['body'], 140)) ?></a><div class="small muted"><?= e($p['u_display_name'] ?? '') ?> · <?= time_tag($p['created_at']) ?></div></li><?php endforeach; ?></ul></section><?php endif; ?>
  <?php if ($threads): ?><section class="card"><h2>Chủ đề (<?= count($threads) ?>)</h2><ul class="thread-mini"><?php foreach ($threads as $t): ?><li><a class="title" href="/chu-de/<?= (int)$t['id'] ?>"><?= e($t['title']) ?></a><div class="small muted"><?= e($t['cat_name']) ?> · <?= (int)$t['reply_count'] ?> trả lời · <?= fmt_date($t['created_at']) ?></div><p class="small"><?= e(excerpt($t['body'], 150)) ?></p></li><?php endforeach; ?></ul></section><?php endif; ?>
  <?php if ($docs): ?><section class="card"><h2>Tài liệu (<?= count($docs) ?>)</h2><div class="doc-grid"><?= implode('', array_map('doc_card', $docs)) ?></div></section><?php endif; ?>
  <?php if ($users): ?><section class="card"><h2>Thành viên</h2><ul class="user-list"><?php foreach ($users as $u): ?><li><?= user_link($u, true) ?> <small class="muted"><?= e(user_type_label($u['user_type']) . ($u['class_name'] ? ' · ' . $u['class_name'] : '')) ?></small></li><?php endforeach; ?></ul></section><?php endif; ?>
  <?php if ($confs): ?><section class="card"><h2>Confession</h2><?php foreach ($confs as $f): ?><a class="conf-mini" href="/confession/<?= (int)$f['number'] ?>"><strong>#<?= e($prefix . $f['number']) ?></strong><p><?= e(excerpt($f['body'], 140)) ?></p></a><?php endforeach; ?></section><?php endif; ?>
</div>
<?php end_render(['title' => $q !== '' ? "Tìm kiếm: $q" : 'Tìm kiếm']);
});

// ------------------------------------------------------------------ Thông báo
get('/thong-bao', function () {
    $u = require_user(false);
    $items = rows('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 100', [$u['id']]);
    run('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0', [$u['id']]);
    if (random_int(1, 20) === 1) run('DELETE FROM notifications WHERE user_id = ? AND created_at < ?', [$u['id'], time() - 86400 * 180]);
    start(); ?>
<div class="container narrow"><?= page_head('🔔 Thông báo') ?>
  <div class="card"><?php if ($items): ?><ul class="notif-list"><?php foreach ($items as $n): ?><li class="<?= $n['is_read'] ? '' : 'unread' ?>">
    <?= $n['link'] ? '<a href="' . e(safe_local($n['link'])) . '">' . e($n['text']) . '</a>' : e($n['text']) ?><small class="muted"><?= time_tag($n['created_at']) ?></small></li><?php endforeach; ?></ul>
  <?php else: echo empty_state('Bạn chưa có thông báo nào.'); endif; ?></div></div>
<?php end_render(['title' => 'Thông báo']);
});

// ------------------------------------------------------------------ Thích
post('/thich', function () {
    if (!user()) {
        if (is_ajax()) json_out(['ok' => false, 'login' => true, 'error' => 'Vui lòng đăng nhập để thích bài viết.'], 401);
        require_user();
    }
    if (is_ajax() && !(int)user()['email_verified'] && email_verification_on()) json_out(['ok' => false, 'error' => 'Bạn cần xác minh email trước.'], 403);
    $u = require_user();
    $type = b('type');
    $id = to_int(b('id'));
    $table = LIKE_TABLES[$type] ?? null;
    if (!$table) throw new HttpError(400);
    if (!val("SELECT id FROM $table WHERE id = ?", [$id])) throw new HttpError(404);
    if (!rate_limit('like:' . $u['id'], 60, 60)) throw new HttpError(429);
    $res = tx(function () use ($u, $type, $id, $table) {
        $ex = val('SELECT 1 FROM likes WHERE user_id = ? AND target_type = ? AND target_id = ?', [$u['id'], $type, $id]);
        if ($ex) {
            run('DELETE FROM likes WHERE user_id = ? AND target_type = ? AND target_id = ?', [$u['id'], $type, $id]);
            run("UPDATE $table SET like_count = GREATEST(0, CAST(like_count AS SIGNED) - 1) WHERE id = ?", [$id]);
        } else {
            run('INSERT INTO likes(user_id, target_type, target_id, created_at) VALUES (?,?,?,?)', [$u['id'], $type, $id, time()]);
            run("UPDATE $table SET like_count = like_count + 1 WHERE id = ?", [$id]);
        }
        return ['liked' => !$ex, 'count' => (int)val("SELECT like_count FROM $table WHERE id = ?", [$id])];
    });
    if (is_ajax()) json_out(['ok' => true] + $res);
    back('/');
});

// ------------------------------------------------------------------ Báo cáo vi phạm
get('/bao-cao', function () {
    require_user();
    $type = qs('loai'); $id = to_int(qs('id'));
    if (!isset(REPORT_TYPES[$type]) || !$id) throw new HttpError(400);
    start(); ?>
<div class="container narrow"><form class="card form" method="post" action="/bao-cao">
  <h1>⚑ Báo cáo vi phạm</h1>
  <p class="muted">Bạn đang báo cáo: <strong><?= e(REPORT_TYPES[$type]) ?> #<?= $id ?></strong>. Ban quản trị sẽ xem xét trong thời gian sớm nhất. Danh tính người báo cáo được giữ kín.</p>
  <?= csrf_field() ?><input type="hidden" name="type" value="<?= e($type) ?>"><input type="hidden" name="id" value="<?= $id ?>">
  <?= field('Lý do', '<select name="reason_kind" required>' . options(['Xúc phạm / bắt nạt', 'Lộ thông tin cá nhân', 'Nội dung phản cảm', 'Spam / quảng cáo', 'Vi phạm bản quyền', 'Thông tin sai sự thật', 'Khác'], '', '— Chọn lý do —') . '</select>') ?>
  <?= field('Mô tả thêm (không bắt buộc)', '<textarea name="reason" rows="4" maxlength="1000"></textarea>') ?>
  <div class="form-actions"><button class="btn btn-danger">Gửi báo cáo</button><a class="btn btn-ghost" href="/" data-back>Huỷ</a></div>
</form></div>
<?php end_render(['title' => 'Báo cáo vi phạm']);
});
post('/bao-cao', function () {
    $u = require_user();
    $type = b('type'); $id = to_int(b('id'));
    if (!isset(REPORT_TYPES[$type]) || !$id) throw new HttpError(400);
    if (!rate_limit('report:' . $u['id'], 15, 3600)) throw new HttpError(429);
    $reason = implode(' – ', array_filter([trim_str(b('reason_kind'), 100), trim_str(b('reason'), 1000)]));
    if ($reason === '') back('/', 'Vui lòng chọn lý do báo cáo.', 'error');
    $dup = val("SELECT 1 FROM reports WHERE reporter_id = ? AND target_type = ? AND target_id = ? AND status = 'open'", [$u['id'], $type, $id]);
    if (!$dup) {
        run('INSERT INTO reports(reporter_id, target_type, target_id, reason, created_at) VALUES (?,?,?,?,?)', [$u['id'], $type, $id, $reason, time()]);
        foreach (rows("SELECT id FROM users WHERE role IN ('admin','mod') AND is_banned = 0") as $a) notify((int)$a['id'], '⚑ Có báo cáo vi phạm mới: ' . REPORT_TYPES[$type] . ' #' . $id, '/quan-tri/bao-cao', false);
    }
    redirect('/', 'Cảm ơn bạn! Báo cáo đã được gửi tới Ban quản trị.');
});

get('/healthz', fn() => json_out(['ok' => true, 'time' => time(), 'version' => APP_VERSION]));
