<?php
declare(strict_types=1);

const USER_FIELDS = ['id', 'username', 'display_name', 'role', 'user_type', 'grad_year', 'class_name', 'avatar'];
function user_cols(string $alias, string $prefix = 'u_'): string {
    return implode(', ', array_map(fn($k) => "$alias.$k AS $prefix$k", USER_FIELDS));
}
function pick_user(?array $row, string $prefix = 'u_'): ?array {
    if (!$row || !isset($row[$prefix . 'id'])) return null;
    $u = [];
    foreach (USER_FIELDS as $k) $u[$k] = $row[$prefix . $k] ?? null;
    return $u;
}

function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . e(Ctx::$csrf) . '">'; }
function role_badge(?array $u): string {
    if (!$u) return '';
    if (($u['role'] ?? '') === 'admin') return '<span class="badge badge-admin">QTV</span>';
    if (($u['role'] ?? '') === 'mod') return '<span class="badge badge-mod">ĐHV</span>';
    if (($u['user_type'] ?? '') === 'teacher') return '<span class="badge badge-teacher">Giáo viên</span>';
    if (($u['user_type'] ?? '') === 'alumni') return '<span class="badge badge-alumni">Cựu HS' . (!empty($u['grad_year']) ? ' ' . e($u['grad_year']) : '') . '</span>';
    return '';
}
function user_link(?array $u, bool $withAvatar = false): string {
    if (!$u || empty($u['username'])) return '<span class="muted">Thành viên đã xoá</span>';
    return '<a class="user-link" href="/thanh-vien/' . e(rawurlencode($u['username'])) . '">' . ($withAvatar ? avatar($u, 'sm') : '')
        . '<span>' . e($u['display_name']) . '</span></a>' . role_badge($u);
}
function user_type_label(?string $t): string { return USER_TYPES[$t] ?? 'Thành viên'; }

function paginate(int $total, int $perPage): array {
    $pages = max(1, (int)ceil($total / $perPage));
    $page = min($pages, max(1, to_int(qs('trang'), 1)));
    return ['page' => $page, 'pages' => $pages, 'offset' => ($page - 1) * $perPage, 'limit' => $perPage];
}
function pager(array $pg): string {
    $page = $pg['page']; $total = $pg['pages'];
    if ($total <= 1) return '';
    $link = function (int $p) {
        $q = $_GET; unset($q['trang']);
        if ($p > 1) $q['trang'] = $p;
        $s = http_build_query($q);
        return e(Ctx::$path . ($s ? '?' . $s : ''));
    };
    $out = [];
    $from = max(1, $page - 2); $to = min($total, $page + 2);
    if ($page > 1) $out[] = '<a href="' . $link($page - 1) . '" rel="prev">‹ Trước</a>';
    if ($from > 1) { $out[] = '<a href="' . $link(1) . '">1</a>'; if ($from > 2) $out[] = '<span>…</span>'; }
    for ($p = $from; $p <= $to; $p++) $out[] = $p === $page ? '<span class="current">' . $p . '</span>' : '<a href="' . $link($p) . '">' . $p . '</a>';
    if ($to < $total) { if ($to < $total - 1) $out[] = '<span>…</span>'; $out[] = '<a href="' . $link($total) . '">' . $total . '</a>'; }
    if ($page < $total) $out[] = '<a href="' . $link($page + 1) . '" rel="next">Sau ›</a>';
    return '<nav class="pager" aria-label="Phân trang">' . implode('', $out) . '</nav>';
}
function like_button(string $type, int $id, $count, bool $liked): string {
    return '<form method="post" action="/thich" class="inline js-like">' . csrf_field()
        . '<input type="hidden" name="type" value="' . e($type) . '"><input type="hidden" name="id" value="' . $id . '">'
        . '<button type="submit" class="like-btn ' . ($liked ? 'liked' : '') . '"' . (user() ? '' : ' title="Đăng nhập để thích"') . '>'
        . '<span class="heart">' . ($liked ? '♥' : '♡') . '</span> <span class="count">' . (int)$count . '</span></button></form>';
}
function report_link(string $type, int $id): string {
    return '<a class="link-muted small" href="/bao-cao?loai=' . e($type) . '&id=' . $id . '" rel="nofollow">⚑ Báo cáo</a>';
}
/** $list: mảng giá trị (value = label) hoặc mảng kết hợp value => label */
function options(array $list, $selected, ?string $placeholder = null): string {
    $out = $placeholder !== null ? '<option value="">' . e($placeholder) . '</option>' : '';
    $assoc = array_keys($list) !== range(0, count($list) - 1);
    foreach ($list as $k => $label) {
        $v = $assoc ? (string)$k : (string)$label;
        $out .= '<option value="' . e($v) . '"' . ((string)$selected === $v ? ' selected' : '') . '>' . e($label) . '</option>';
    }
    return $out;
}
function empty_state(string $text, string $actionHtml = ''): string {
    return '<div class="empty"><div class="empty-icon">' . icon('info', 26) . '</div><p>' . e($text) . '</p>' . $actionHtml . '</div>';
}
function field(string $label, string $inputHtml, ?string $hint = null): string {
    return '<label class="field"><span class="field-label">' . e($label) . '</span>' . $inputHtml . ($hint ? '<small class="hint">' . e($hint) . '</small>' : '') . '</label>';
}
function page_head(string $title, ?string $subtitle = null, string $actionsHtml = ''): string {
    $icon = '';
    if (preg_match('/^(\X)\s+(.+)$/u', $title, $m) && !preg_match('/[\p{L}\p{N}]/u', $m[1])) { $icon = $m[1]; $title = $m[2]; }
    return '<div class="phead">' . ($icon ? '<span class="phead-ico" aria-hidden="true">' . e($icon) . '</span>' : '')
        . '<div class="phead-text"><h1>' . e($title) . '</h1>' . ($subtitle ? '<p>' . e($subtitle) . '</p>' : '') . '</div>'
        . ($actionsHtml ? '<div class="phead-act">' . $actionsHtml . '</div>' : '') . '</div>';
}
function flash_box(?string $msg, string $type = 'error'): string {
    return $msg ? '<div class="flash flash-' . e($type) . '">' . e($msg) . '</div>' : '';
}
function sel(bool $c): string { return $c ? ' selected' : ''; }
function chk(bool $c): string { return $c ? ' checked' : ''; }

// ============================================================================
// Khung trang
// ============================================================================
const NAV_ICONS = [
    ['/', 'home', 'Trang chủ', 'home'], ['/dien-dan', 'forum', 'Hỏi đáp', 'forum'], ['/tai-lieu', 'book', 'Tài liệu', 'docs'],
    ['/cau-lac-bo', 'grid', 'Câu lạc bộ', 'clubs'], ['/cuu-hoc-sinh', 'cap', 'Cựu học sinh', 'alumni'], ['/confession', 'mail', 'Confession', 'confession'],
];
const BOTTOM_NAV = [
    ['/', '🏠', 'Trang chủ', 'home'], ['/dien-dan', '💬', 'Diễn đàn', 'forum'], ['/tai-lieu', '📚', 'Tài liệu', 'docs'],
    ['/confession', '💌', 'Confession', 'confession'], ['/menu', '☰', 'Menu', 'menu'],
];
const NAV = [
    ['/', 'Trang chủ', 'home'], ['/dien-dan', 'Diễn đàn', 'forum'], ['/tai-lieu', 'Tài liệu ôn thi', 'docs'],
    ['/cau-lac-bo', 'Câu lạc bộ', 'clubs'], ['/cuu-hoc-sinh', 'Cựu học sinh', 'alumni'], ['/confession', 'Confession', 'confession'],
];

/** In trang hoàn chỉnh. $o: title, active, description, status */
function render(string $body, array $o = []): never {
    $siteName = setting('site_name');
    $u = user();
    $unread = 0; $pending = 0;
    if ($u) {
        $unread = (int)val('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0', [$u['id']]);
        if (is_mod()) $pending = (int)val("SELECT (SELECT COUNT(*) FROM confessions WHERE status='pending') + (SELECT COUNT(*) FROM documents WHERE status='pending') + (SELECT COUNT(*) FROM reports WHERE status='open')");
    }
    $title = $o['title'] ?? null;
    $fullTitle = $title ? "$title · $siteName" : $siteName;
    $desc = $o['description'] ?? "$siteName – diễn đàn, tài liệu ôn thi THPT, câu lạc bộ, cựu học sinh và confession của " . setting('school_name') . '.';
    $active = $o['active'] ?? '';
    $flash = Ctx::$flash;
    $v = APP_VERSION;
    $canonical = site_url() . Ctx::$path;
    $searchVal = Ctx::$path === '/tim-kiem' ? qs('q') : '';
    $needVerify = $u && !(int)$u['email_verified'] && email_verification_on() && !in_array(Ctx::$path, ['/xac-minh-email'], true);

    http_response_code($o['status'] ?? 200);
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store');
    ?><!doctype html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($fullTitle) ?></title>
<meta name="description" content="<?= e($desc) ?>">
<meta property="og:title" content="<?= e($fullTitle) ?>">
<meta property="og:description" content="<?= e($desc) ?>">
<meta property="og:type" content="website">
<meta property="og:image" content="<?= e(site_url()) ?>/public/img/logo.png">
<meta property="og:url" content="<?= e($canonical) ?>">
<link rel="canonical" href="<?= e($canonical) ?>">
<meta name="theme-color" content="#14306b">
<meta name="csrf" content="<?= e(Ctx::$csrf) ?>">
<link rel="icon" href="/public/img/favicon.png" type="image/png">
<link rel="apple-touch-icon" href="/public/img/apple-touch-icon.png">
<link rel="manifest" href="/public/manifest.webmanifest?v=<?= $v ?>" crossorigin="use-credentials">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="TDT Hub">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap">
<link rel="stylesheet" href="/public/css/style.css?v=<?= $v ?>">
<script src="/public/js/theme.js?v=<?= $v ?>"></script>
<script src="/public/js/app.js?v=<?= $v ?>" defer></script>
</head>
<body>
<a class="skip-link" href="#noi-dung">Bỏ qua đến nội dung</a>
<header class="topbar">
  <div class="topbar-in">
    <a class="brand" href="/" aria-label="<?= e($siteName) ?>">
      <img class="brand-logo" src="/public/img/logo.png" alt="Logo Trường THPT Tống Duy Tân" width="40" height="35">
      <span class="brand-text"><strong><?= e(brand()) ?></strong><small>THPT Tống Duy Tân</small></span>
    </a>
    <nav class="mainnav" aria-label="Điều hướng chính">
      <?php foreach (NAV_ICONS as [$href, $ico, $label, $key]): ?><a href="<?= $href ?>"<?= $active === $key ? ' class="active" aria-current="page"' : '' ?>><?= icon($ico, 18) ?><span><?= e($label) ?></span></a><?php endforeach; ?>
    </nav>
    <div class="top-tools">
      <form class="top-search" action="/tim-kiem" method="get" role="search"><?= icon('search', 17) ?><input type="search" name="q" placeholder="Tìm kiếm" aria-label="Tìm kiếm" value="<?= e($searchVal) ?>"></form>
      <a class="tool-btn only-sm" href="/tim-kiem" aria-label="Tìm kiếm"><?= icon('search') ?></a>
      <button type="button" class="tool-btn hide-sm" data-theme-toggle aria-label="Đổi giao diện sáng/tối" title="Giao diện sáng / tối"><?= icon('moon') ?></button>
    <?php if ($u): ?>
      <?php if (is_mod()): ?><a class="tool-btn" href="/quan-tri" title="Quản trị" aria-label="Quản trị"><?= icon('shield') ?><?php if ($pending): ?><span class="dot"><?= $pending ?></span><?php endif; ?></a><?php endif; ?>
      <div class="notif-wrap">
        <a class="tool-btn" href="/thong-bao" title="Thông báo" aria-label="Thông báo" data-notif-toggle aria-haspopup="true"><?= icon('bell') ?><span class="dot" data-notif-dot<?= $unread ? '' : ' hidden' ?>><?= $unread > 99 ? '99+' : $unread ?></span></a>
        <div class="notif-drop" data-notif-drop hidden><div class="nd-head"><strong>Thông báo</strong><a href="/thong-bao">Xem tất cả</a></div><div class="nd-list" data-notif-list><p class="nd-empty">Đang tải…</p></div></div>
      </div>
      <details class="user-menu">
        <summary aria-label="Tài khoản"><?= avatar($u, 'sm') ?></summary>
        <div class="menu">
          <a class="menu-me" href="/thanh-vien/<?= e(rawurlencode($u['username'])) ?>"><?= avatar($u) ?><span><strong><?= e($u['display_name']) ?></strong><small>Xem trang cá nhân</small></span></a>
          <a href="/tai-khoan"><?= icon('settings', 18) ?>Cài đặt tài khoản</a>
          <a href="/tai-lieu/cua-toi"><?= icon('folder', 18) ?>Tài liệu của tôi</a>
          <?php if (is_mod()): ?><a href="/quan-tri"><?= icon('shield', 18) ?>Trang quản trị</a><?php endif; ?>
          <a href="/cai-ung-dung" data-install-app><?= icon('download', 18) ?>Cài ứng dụng</a>
          <button type="button" data-theme-toggle><?= icon('moon', 18) ?>Giao diện sáng / tối</button>
          <a href="/ho-tro"><?= icon('help', 18) ?>Cần giúp đỡ</a>
          <form method="post" action="/dang-xuat"><?= csrf_field() ?><button type="submit"><?= icon('logout', 18) ?>Đăng xuất</button></form>
        </div>
      </details>
    <?php else: ?>
      <a class="btn btn-sm btn-ghost" href="/dang-nhap">Đăng nhập</a>
      <a class="btn btn-sm hide-xs" href="/dang-ky">Đăng ký</a>
    <?php endif; ?>
    </div>
  </div>
</header>
<?php if ($needVerify): ?><div class="container"><div class="flash flash-info">Tài khoản của bạn chưa xác minh email. <a href="/xac-minh-email"><strong>Xác minh ngay</strong></a> để đăng bài, bình luận và nhận thông báo.</div></div><?php endif; ?>
<?php if ($flash): ?><div class="container"><div class="flash flash-<?= e($flash['type'] ?? 'info') ?>" role="status" data-flash><?= e($flash['msg'] ?? '') ?><button type="button" class="flash-close" aria-label="Đóng" data-flash-close>×</button></div></div><?php endif; ?>
<main id="noi-dung" class="<?= !empty($o['wide']) ? 'main-wide' : '' ?>">
<?= strip_chrome_emoji($body) ?>
</main>
<footer class="site-footer">
  <div class="container footer-grid">
    <div>
      <div class="footer-brand"><img class="logo-img" src="/public/img/logo.png" alt="" width="42" height="36"><strong><?= e(setting('school_name')) ?></strong></div>
      <p><?= e(setting('tagline')) ?></p>
      <p class="small">📍 <?= e(setting('address')) ?></p>
      <?php if (setting('contact_phone')): ?><p class="small">☎ <?= e(setting('contact_phone')) ?></p><?php endif; ?>
      <?php if (setting('contact_email')): ?><p class="small">✉ <a href="mailto:<?= e(setting('contact_email')) ?>"><?= e(setting('contact_email')) ?></a></p><?php endif; ?>
    </div>
    <div>
      <h4>Khám phá</h4>
      <a href="/tin-tuc">Bảng tin cộng đồng</a><a href="/dien-dan">Diễn đàn</a><a href="/tai-lieu">Tài liệu ôn thi</a><a href="/cau-lac-bo">Câu lạc bộ</a>
    </div>
    <div>
      <h4>Cộng đồng</h4>
      <a href="/cuu-hoc-sinh">Cựu học sinh</a><a href="/confession">Confession</a><a href="/confession/tra-cuu">Tra cứu confession</a>
      <?php if (setting('facebook_url')): ?><a href="<?= e(setting('facebook_url')) ?>" target="_blank" rel="noopener">Fanpage cộng đồng</a><?php endif; ?>
      <?php if (setting('school_official_url')): ?><a href="<?= e(setting('school_official_url')) ?>" target="_blank" rel="noopener">Kênh chính thức của trường ↗</a><?php endif; ?>
    </div>
    <div>
      <h4>Thông tin</h4>
      <a href="/gioi-thieu">Giới thiệu</a><a href="/noi-quy">Nội quy cộng đồng</a><a href="/quyen-rieng-tu">Quyền riêng tư</a><a href="/ho-tro">Cần giúp đỡ?</a>
    </div>
  </div>
  <div class="container footer-bottom small"><p class="footer-note">Đây là trang cộng đồng do học sinh tự lập và vận hành, <strong>không phải kênh thông tin chính thức</strong> của Trường THPT Tống Duy Tân. Bài viết, thông báo và tài liệu do thành viên chia sẻ cho nhau; thông tin chính thức vui lòng xem từ nhà trường và thầy cô.</p>© <?= date('Y') ?> <?= e($siteName) ?>. Nội dung do thành viên đóng góp, được Ban quản trị kiểm duyệt.</div>
</footer>
<nav class="dock" aria-label="Điều hướng nhanh">
  <a href="/"<?= $active === 'home' ? ' class="active"' : '' ?>><?= icon('home', 22) ?><span>Trang chủ</span></a>
  <a href="/dien-dan"<?= $active === 'forum' ? ' class="active"' : '' ?>><?= icon('forum', 22) ?><span>Hỏi đáp</span></a>
  <a href="<?= $u ? '/#dang-bai' : '/dang-ky' ?>" data-new-post aria-label="Đăng bài mới"><span class="dock-new"><?= icon('plus', 22) ?></span><span>Đăng bài</span></a>
  <a href="/tai-lieu"<?= $active === 'docs' ? ' class="active"' : '' ?>><?= icon('book', 22) ?><span>Tài liệu</span></a>
  <a href="/menu"<?= $active === 'menu' ? ' class="active"' : '' ?>><?= icon('menu', 22) ?><span>Menu</span></a>
</nav>
<div class="toast" data-toast hidden></div>
</body>
</html>
<?php
    throw new Done();
}

/** Bắt đầu ghi HTML vào bộ đệm; dùng cùng end_render() */
function start(): void { ob_start(); }
function end_render(array $o = []): never { render((string)ob_get_clean(), $o); }

function doc_card(array $d): string {
    return '<a class="doc-card" href="/tai-lieu/' . (int)$d['id'] . '"><span class="doc-subject">' . e($d['subject']) . '</span><strong>' . e($d['title']) . '</strong>'
        . '<small class="muted">' . e($d['grade']) . ' · ' . e($d['doc_type']) . '</small>'
        . '<small class="muted">⬇ ' . (int)$d['downloads'] . ' lượt tải · ' . fmt_date($d['created_at']) . '</small></a>';
}
