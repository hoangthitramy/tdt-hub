<?php
/**
 * TDT Hub – bảng tin cộng đồng: trạng thái (chữ, nền màu, ảnh, video, bình chọn), 6 cảm xúc,
 * bình luận kèm ảnh/video, #hashtag, @nhắc tên, xu hướng và bảng "năng nổ tuần này".
 * Chỉ thành viên đã đăng nhập mới xem được (bảo vệ học sinh).
 */
declare(strict_types=1);

const FEED_PAGE = 10;
const POST_MAX_IMAGES = 6;

function post_images(?string $json): array {
    $a = $json ? json_decode($json, true) : [];
    return is_array($a) ? array_values(array_filter($a, fn($x) => is_string($x) && is_media_path($x))) : [];
}
function load_post(int $id): ?array {
    return row('SELECT p.*, ' . user_cols('u') . ' FROM posts p LEFT JOIN users u ON u.id = p.user_id WHERE p.id = ?', [$id]);
}
function can_see_post(array $p): bool { return !(int)$p['is_hidden'] || is_mod() || uid() === (int)$p['user_id']; }

// ------------------------------------------------------------------ Thành phần hiển thị
function media_html(?string $rel, ?string $type, string $class = ''): string {
    if (!is_media_path($rel)) return '';
    if ($type === 'video' || preg_match('/\.(mp4|webm)$/', (string)$rel)) {
        return '<video class="' . e($class) . '" src="/' . e($rel) . '" controls preload="metadata" playsinline></video>';
    }
    return '<a class="' . e($class) . '" href="/' . e($rel) . '" data-zoom><img src="/' . e($rel) . '" alt="Ảnh đính kèm" loading="lazy"></a>';
}

function comment_html(array $c, array $post): string {
    $cu = pick_user($c);
    $own = uid() === (int)$c['user_id'];
    $canDel = $own || is_mod() || uid() === (int)$post['user_id'];
    return '<li class="cmt' . ((int)$c['is_hidden'] ? ' is-hidden' : '') . '" id="bl-' . (int)$c['id'] . '">' . avatar($cu, 'sm')
        . '<div class="cmt-main"><div class="cmt-head">' . user_link($cu) . '<span class="cmt-time">' . time_tag($c['created_at']) . '</span></div>'
        . ($c['body'] !== '' ? '<div class="prose">' . rich_text($c['body']) . '</div>' : '')
        . media_html($c['media'] ?? null, $c['media_type'] ?? null, 'cmt-media')
        . '<div class="cmt-tools">'
        . (user() ? '<button type="button" class="link-btn" data-reply-to="' . e($cu['username'] ?? '') . '">Trả lời</button>' : '')
        . ($canDel ? '<form class="inline" method="post" action="/binh-luan-bai/' . (int)$c['id'] . '/xoa" data-confirm="Xoá bình luận này?">' . csrf_field() . '<button class="link-btn">Xoá</button></form>' : '')
        . (user() && !$own ? '<a class="link-muted" href="/bao-cao?loai=pcomment&id=' . (int)$c['id'] . '">Báo cáo</a>' : '')
        . '</div></div></li>';
}

function reaction_summary(array $counts): string {
    arsort($counts);
    $total = array_sum($counts);
    if (!$total) return '';
    $icons = '';
    foreach (array_slice(array_keys($counts), 0, 3) as $k) $icons .= '<span>' . REACTIONS[$k][0] . '</span>';
    return '<span class="react-icons">' . $icons . '</span> ' . $total;
}

function poll_html(array $p, array $opts, ?int $myVote): string {
    if (!$opts) return '';
    $total = array_sum(array_map(fn($o) => (int)$o['votes'], $opts));
    $showResult = $myVote !== null || uid() === (int)$p['user_id'] || !user();
    $h = '<form class="poll" method="post" action="/binh-chon" data-poll>' . csrf_field() . '<input type="hidden" name="post_id" value="' . (int)$p['id'] . '">';
    foreach ($opts as $o) {
        $pct = $total ? (int)round((int)$o['votes'] * 100 / $total) : 0;
        $mine = $myVote === (int)$o['idx'];
        $h .= '<button class="poll-opt' . ($mine ? ' mine' : '') . ($showResult ? ' show' : '') . '" name="idx" value="' . (int)$o['idx'] . '"' . (user() ? '' : ' disabled') . '>'
            . '<span class="poll-bar" style="width:' . ($showResult ? $pct : 0) . '%"></span><span class="poll-text">' . ($mine ? '✔ ' : '') . e($o['text']) . '</span>'
            . ($showResult ? '<span class="poll-pct">' . $pct . '%</span>' : '') . '</button>';
    }
    return $h . '<div class="poll-foot">' . $total . ' lượt bình chọn' . ($myVote === null && user() ? ' · chọn một phương án để xem kết quả' : ' · có thể đổi lựa chọn') . '</div></form>';
}

function post_card(array $p, array $x = [], bool $full = false): string {
    $id = (int)$p['id'];
    $au = pick_user($p);
    $own = uid() === (int)$p['user_id'];
    $imgs = post_images($p['images']);
    $n = count($imgs);
    $mine = $x['mine'] ?? null;
    $comments = $x['comments'] ?? [];
    $url = site_url() . '/bai-viet/' . $id;
    $bg = isset(POST_BGS[$p['bg'] ?? '']) && !$n && !$p['video'] ? $p['bg'] : null;
    $long = !$full && !$bg && mb_strlen($p['body']) > 500;

    $items = '';
    if ($own || is_mod()) $items .= '<a href="/bai-viet/' . $id . '/sua">' . icon('edit', 17) . 'Sửa bài</a><form method="post" action="/bai-viet/' . $id . '/xoa" data-confirm="Xoá bài viết này? Không thể khôi phục.">' . csrf_field() . '<button>' . icon('trash', 17) . 'Xoá bài</button></form>';
    if (is_mod()) $items .= '<form method="post" action="/bai-viet/' . $id . '/an">' . csrf_field() . '<button>' . ((int)$p['is_hidden'] ? icon('eye-off', 17) . 'Hiện lại bài' : icon('eye-off', 17) . 'Ẩn bài (vi phạm)') . '</button></form>';
    if (user() && !$own) $items .= '<a href="/bao-cao?loai=post&id=' . $id . '">' . icon('flag', 17) . 'Báo cáo</a>';
    $items .= '<button type="button" data-copy-link="' . e($url) . '">' . icon('link', 17) . 'Sao chép liên kết</button>';
    $menu = '<details class="post-menu"><summary aria-label="Tuỳ chọn">' . icon('more') . '</summary><div class="menu">' . $items . '</div></details>';

    if ($bg) $body = '<div class="post-bg bg-' . e($bg) . '"><div>' . rich_text($p['body']) . '</div></div>';
    else $body = ($p['body'] !== '' ? '<div class="post-body prose' . ($long ? ' clamp-post' : '') . '">' . rich_text($p['body']) . '</div>' . ($long ? '<button type="button" class="see-more" data-see-more>Đọc tiếp ⌄</button>' : '') : '');

    $mediaBox = '';
    if ($p['video'] && is_media_path($p['video'])) $mediaBox = '<div class="post-media">' . media_html($p['video'], 'video', 'post-video') . '</div>';
    elseif ($n) {
        $shown = array_slice($imgs, 0, 4);
        $mediaBox = '<div class="post-media"><div class="pics pics-' . count($shown) . '" data-gallery="' . e(json_encode(array_map(fn($i) => '/' . $i, $imgs))) . '">';
        foreach ($shown as $i => $img) {
            $more = ($i === 3 && $n > 4) ? '<span class="pics-more">+' . ($n - 4) . '</span>' : '';
            $mediaBox .= '<a href="/' . e($img) . '" data-index="' . $i . '"><img src="/' . e($img) . '" alt="Ảnh bài viết" loading="lazy">' . $more . '</a>';
        }
        $mediaBox .= '</div></div>';
    } elseif ($yt = youtube_id($p['body'])) {
        $mediaBox = '<div class="post-media"><div class="yt"><iframe src="https://www.youtube-nocookie.com/embed/' . e($yt) . '" title="Video YouTube" loading="lazy" allow="accelerometer; encrypted-media; picture-in-picture" allowfullscreen></iframe></div></div>';
    }

    $react = '<form class="react" method="post" action="/cam-xuc" data-react>' . csrf_field() . '<input type="hidden" name="post_id" value="' . $id . '">'
        . '<button type="button" class="act-btn react-main' . ($mine ? ' on' : '') . '" data-react-toggle aria-label="Thả cảm xúc">'
        . '<span class="react-cur">' . ($mine ? REACTIONS[$mine][0] : icon('heart', 19)) . '</span><span class="react-label">' . ($mine ? e(REACTIONS[$mine][1]) : 'Thích') . '</span></button>'
        . '<div class="react-pick" role="group" aria-label="Chọn cảm xúc">';
    foreach (REACTIONS as $k => [$emo, $label]) $react .= '<button name="kind" value="' . $k . '" title="' . e($label) . '" class="' . ($mine === $k ? 'on' : '') . '">' . $emo . '</button>';
    $react .= '</div></form>';

    $cmts = '';
    $hiddenCount = (int)$p['comment_count'] - count($comments);
    if (!$full && $hiddenCount > 0) $cmts .= '<a class="cmt-more" href="/bai-viet/' . $id . '#binh-luan">Xem thêm ' . $hiddenCount . ' bình luận</a>';
    $cmts .= '<ul class="cmt-list">' . implode('', array_map(fn($c) => comment_html($c, $p), $comments)) . '</ul>';
    if (user()) {
        $cmts .= '<form class="cmt-form js-comment" method="post" action="/bai-viet/' . $id . '/binh-luan" enctype="multipart/form-data">' . csrf_field() . avatar(user(), 'sm')
            . '<div class="cmt-box"><textarea name="body" rows="1" maxlength="2000" placeholder="Viết bình luận… (Enter để gửi)" data-autogrow></textarea>'
            . '<div class="cmt-attach" data-attach-preview></div>'
            . '<div class="cmt-actions"><label class="icon-btn" title="Đính kèm ảnh hoặc video" aria-label="Đính kèm ảnh hoặc video">' . icon('clip', 18) . '<input type="file" name="media" accept="image/*,video/mp4,video/webm,video/quicktime" hidden data-attach></label>'
            . '<button type="button" class="icon-btn" data-emoji title="Chèn emoji" aria-label="Chèn emoji">' . icon('smile', 18) . '</button><button class="send-btn" aria-label="Gửi bình luận">' . icon('send', 16) . '</button></div></div></form>';
    }

    return '<article class="post-card' . ((int)$p['is_hidden'] ? ' is-hidden' : '') . '" id="bv-' . $id . '">'
        . '<header class="post-head">' . avatar($au) . '<div class="post-who"><div class="post-name">' . user_link($au) . '</div>'
        . '<a class="post-time" href="/bai-viet/' . $id . '">' . time_tag($p['created_at']) . ($au && $au['class_name'] ? ' · ' . e($au['class_name']) : '') . ($p['updated_at'] ? ' · đã sửa' : '') . ((int)$p['is_hidden'] ? ' · <span class="tag tag-bad">Đã ẩn</span>' : '') . '</a></div>' . $menu . '</header>'
        . $body . $mediaBox . poll_html($p, $x['poll'] ?? [], $x['vote'] ?? null)
        . '<div class="post-stats"><span data-react-summary>' . reaction_summary($x['reacts'] ?? []) . '</span>'
        . '<a href="/bai-viet/' . $id . '#binh-luan" data-cmt-count>' . ((int)$p['comment_count'] ? (int)$p['comment_count'] . ' bình luận' : '') . '</a></div>'
        . '<div class="post-acts">' . $react
        . '<button type="button" class="act-btn" data-focus-comment="' . $id . '">' . icon('comment', 19) . '<span class="react-label">Bình luận</span></button>'
        . '<button type="button" class="act-btn" data-copy-link="' . e($url) . '">' . icon('share', 19) . '<span class="react-label">Chia sẻ</span></button>'
        . '</div><div class="post-comments" id="binh-luan-' . $id . '">' . $cmts . '</div></article>';
}

function feed_posts(string $where, array $params, int $limit = FEED_PAGE, string $join = ''): array {
    $posts = rows('SELECT p.*, ' . user_cols('u') . " FROM posts p LEFT JOIN users u ON u.id = p.user_id $join WHERE $where ORDER BY p.id DESC LIMIT ?", array_merge($params, [$limit]));
    if (!$posts) return [[], []];
    $in = implode(',', array_map(fn($p) => (int)$p['id'], $posts));
    $x = [];
    foreach (rows("SELECT post_id, kind, COUNT(*) n FROM reactions WHERE post_id IN ($in) GROUP BY post_id, kind") as $r) $x[(int)$r['post_id']]['reacts'][$r['kind']] = (int)$r['n'];
    foreach (rows("SELECT * FROM poll_options WHERE post_id IN ($in) ORDER BY post_id, idx") as $o) $x[(int)$o['post_id']]['poll'][] = $o;
    if (user()) {
        foreach (rows("SELECT post_id, kind FROM reactions WHERE user_id = ? AND post_id IN ($in)", [uid()]) as $r) $x[(int)$r['post_id']]['mine'] = $r['kind'];
        foreach (rows("SELECT post_id, idx FROM poll_votes WHERE user_id = ? AND post_id IN ($in)", [uid()]) as $r) $x[(int)$r['post_id']]['vote'] = (int)$r['idx'];
    }
    foreach ($posts as $p) {
        if ((int)$p['comment_count'] > 0) {
            $x[(int)$p['id']]['comments'] = array_reverse(rows('SELECT c.*, ' . user_cols('u') . ' FROM post_comments c LEFT JOIN users u ON u.id = c.user_id WHERE c.post_id = ? AND c.is_hidden = 0 ORDER BY c.id DESC LIMIT 2', [$p['id']]));
        }
    }
    return [$posts, $x];
}
function render_post_list(array $posts, array $x, string $moreBase): string {
    $html = '';
    foreach ($posts as $p) $html .= post_card($p, $x[(int)$p['id']] ?? []);
    if (count($posts) >= FEED_PAGE) {
        $sep = str_contains($moreBase, '?') ? '&' : '?';
        $html .= '<a class="btn btn-ghost btn-block load-more" href="' . e($moreBase . $sep . 'truoc=' . (int)end($posts)['id']) . '" data-load-more>Xem thêm bài viết ↓</a>';
    }
    return $html;
}

function composer(): string {
    $u = user();
    $bgs = '<button type="button" class="bg-dot bg-none on" data-bg="" title="Không nền">✕</button>';
    foreach (POST_BGS as $k => $label) $bgs .= '<button type="button" class="bg-dot bg-' . $k . '" data-bg="' . $k . '" title="' . e($label) . '"></button>';
    return '<form class="composer" id="dang-bai" method="post" action="/bai-viet" enctype="multipart/form-data" data-composer>' . csrf_field()
        . '<input type="hidden" name="bg" value="" data-bg-input>'
        . '<div class="composer-top">' . avatar($u) . '<div class="composer-input"><textarea name="body" rows="2" maxlength="5000" placeholder="Bạn muốn chia sẻ điều gì, ' . e(first_name($u['display_name'])) . '?" data-autogrow></textarea></div></div>'
        . '<div class="composer-bgs" data-bg-row hidden>' . $bgs . '</div>'
        . '<div class="composer-preview" data-preview></div>'
        . '<div class="composer-poll" data-poll-box hidden><strong>Bình chọn</strong>'
        . '<input name="poll[]" maxlength="120" placeholder="Phương án 1"><input name="poll[]" maxlength="120" placeholder="Phương án 2"><input name="poll[]" maxlength="120" placeholder="Phương án 3 (không bắt buộc)"><input name="poll[]" maxlength="120" placeholder="Phương án 4 (không bắt buộc)"></div>'
        . '<div class="composer-bar">'
        . '<label class="tool-chip">' . icon('image', 18) . '<span>Ảnh/Video</span><input type="file" name="media[]" accept="image/*,video/mp4,video/webm,video/quicktime" multiple hidden data-images data-max="' . POST_MAX_IMAGES . '" data-max-video-mb="' . max_upload_mb() . '"></label>'
        . '<button type="button" class="tool-chip" data-poll-toggle>' . icon('chart', 18) . '<span>Bình chọn</span></button>'
        . '<button type="button" class="tool-chip" data-bg-toggle>' . icon('type', 18) . '<span>Nền màu</span></button>'
        . '<button type="button" class="tool-chip" data-emoji>' . icon('smile', 18) . '<span>Biểu cảm</span></button>'
        . '<button class="btn composer-submit">Đăng</button></div></form>';
}

// ------------------------------------------------------------------ Cột "Khám phá"
function trending_tags(int $limit = 8): array {
    return rows('SELECT tag, COUNT(*) n FROM post_tags WHERE created_at > ? GROUP BY tag ORDER BY n DESC, MAX(created_at) DESC LIMIT ?', [time() - 7 * 86400, $limit]);
}
function weekly_leaders(int $limit = 5): array {
    $since = time() - 7 * 86400;
    return rows("SELECT u.id, u.username, u.display_name, u.role, u.user_type, u.grad_year, u.class_name, u.avatar, x.pts FROM (
        SELECT user_id, SUM(pts) pts FROM (
          SELECT user_id, 3 pts FROM posts WHERE created_at > ? AND is_hidden = 0
          UNION ALL SELECT user_id, 1 FROM post_comments WHERE created_at > ? AND is_hidden = 0
          UNION ALL SELECT user_id, 2 FROM replies WHERE created_at > ? AND is_hidden = 0
          UNION ALL SELECT user_id, 4 FROM documents WHERE created_at > ? AND status = 'approved'
        ) a WHERE user_id IS NOT NULL GROUP BY user_id) x JOIN users u ON u.id = x.user_id WHERE u.is_banned = 0 ORDER BY x.pts DESC LIMIT ?", [$since, $since, $since, $since, $limit]);
}
function explore_panel(bool $countdown = true): string {
    $h = !$countdown ? '' : '<div class="xp-count" data-countdown="' . e(setting('exam_date')) . '"><div class="xp-label">' . icon('clock', 16) . e(setting('exam_label')) . '</div>'
        . '<div class="xp-num"><b data-cd="d">–</b><small>ngày</small><b data-cd="h">–</b><small>giờ</small><b data-cd="m">–</b><small>phút</small><b data-cd="s">–</b><small>giây</small></div><div class="xp-foot">Ngày thi dự kiến: ' . e(vn_date(setting('exam_date'))) . '</div></div>';
    $tags = trending_tags();
    $h .= '<section class="xp-box"><h3>Xu hướng tuần này</h3>';
    if ($tags) { $h .= '<div class="trend-list">'; foreach ($tags as $i => $t) $h .= '<a href="/hashtag/' . e(rawurlencode($t['tag'])) . '"><span class="trend-rank">' . ($i + 1) . '</span><span><b>#' . e($t['tag']) . '</b><small>' . (int)$t['n'] . ' bài viết</small></span></a>'; $h .= '</div>'; }
    else $h .= '<p class="small muted">Chưa có hashtag nào. Gắn <b>#hashtag</b> vào bài viết để chủ đề xuất hiện tại đây.</p>';
    $h .= '</section>';
    $leaders = weekly_leaders();
    if ($leaders) {
        $h .= '<section class="xp-box"><h3>Thành viên tích cực</h3><ol class="leader-list">';
        foreach ($leaders as $i => $l) $h .= '<li><span class="medal">' . ($i + 1) . '</span>' . avatar($l, 'sm') . '<a href="/thanh-vien/' . e(rawurlencode($l['username'])) . '">' . e($l['display_name']) . '</a><b>' . (int)$l['pts'] . ' điểm</b></li>';
        $h .= '</ol><p class="tiny muted">Đăng bài +3 · trả lời diễn đàn +2 · bình luận +1 · tài liệu được duyệt +4</p></section>';
    }
    $news = rows('SELECT id, title, kind, event_date, created_at FROM announcements ORDER BY is_pinned DESC, created_at DESC LIMIT 3');
    $h .= '<section class="xp-box"><h3>Bảng tin cộng đồng <a href="/tin-tuc">Tất cả</a></h3>';
    foreach ($news as $n) $h .= '<a class="xp-item" href="/tin-tuc/' . (int)$n['id'] . '">' . e(excerpt($n['title'], 70)) . '<small>' . ($n['event_date'] ? e(vn_date($n['event_date'])) : fmt_date($n['created_at'])) . '</small></a>';
    $h .= '</section>';
    $clubs = rows("SELECT cl.slug, cl.name, cl.icon, cl.color, m.status FROM clubs cl LEFT JOIN club_members m ON m.club_id = cl.id AND m.user_id = ? WHERE cl.is_active = 1 ORDER BY m.status IS NULL, cl.name LIMIT 4", [uid()]);
    $h .= '<section class="xp-box"><h3>Câu lạc bộ <a href="/cau-lac-bo">Tất cả</a></h3>';
    foreach ($clubs as $c) $h .= '<a class="xp-item xp-club" href="/cau-lac-bo/' . e($c['slug']) . '"><span class="club-icon" style="background:' . e($c['color'] ?: '#2563eb') . '">' . e($c['icon'] ?: '★') . '</span><span>' . e($c['name']) . ($c['status'] === 'approved' ? ' <span class="tag tag-ok">Thành viên</span>' : ($c['status'] === 'pending' ? ' <span class="tag tag-warn">Chờ duyệt</span>' : '')) . '</span></a>';
    $h .= '</section>';
    $conf = row("SELECT number, body FROM confessions WHERE status='approved' ORDER BY approved_at DESC LIMIT 1");
    $h .= '<section class="xp-box xp-conf"><h3>Confession</h3>' . ($conf ? '<a class="xp-item" href="/confession/' . (int)$conf['number'] . '">#' . e(setting('confession_prefix') . $conf['number']) . ' – ' . e(excerpt($conf['body'], 100)) . '</a>' : '<p class="small muted">Chưa có confession nào.</p>')
        . '<a class="btn btn-sm btn-ghost btn-block" href="/confession/gui">Gửi confession ẩn danh</a></section>';
    return $h . '<p class="tiny muted xp-foot-links"><a href="/gioi-thieu">Giới thiệu</a> · <a href="/noi-quy">Nội quy</a> · <a href="/quyen-rieng-tu">Quyền riêng tư</a> · <a href="/ho-tro">Hỗ trợ</a> · © ' . date('Y') . ' ' . e(setting('school_name')) . '</p>';
}

function quick_tiles(): string {
    $tiles = [['/dien-dan', 'forum', 'Hỏi đáp'], ['/tai-lieu', 'book', 'Tài liệu'], ['/cau-lac-bo', 'grid', 'Câu lạc bộ'], ['/confession', 'mail', 'Confession'], ['/cuu-hoc-sinh', 'cap', 'Cựu học sinh'], ['/tin-tuc', 'megaphone', 'Bảng tin']];
    $h = '<nav class="shortcuts" aria-label="Lối tắt">';
    foreach ($tiles as [$href, $ico, $label]) $h .= '<a href="' . $href . '">' . icon($ico, 18) . '<span>' . $label . '</span></a>';
    return $h . '</nav>';
}

const SUBJECT_TONES = ['Toán' => 'amber', 'Ngữ văn' => 'blue', 'Tiếng Anh' => 'green', 'Vật lí' => 'violet', 'Hóa học' => 'teal',
    'Sinh học' => 'green', 'Lịch sử' => 'red', 'Địa lí' => 'teal', 'GD Kinh tế & Pháp luật' => 'violet', 'Tin học' => 'blue', 'Công nghệ' => 'amber'];

function greeting(): string {
    $h = (int)date('G');
    return $h < 11 ? 'Chào buổi sáng' : ($h < 14 ? 'Chào buổi trưa' : ($h < 18 ? 'Chào buổi chiều' : 'Chào buổi tối'));
}

/** Vòng đếm ngược tới ngày thi (dùng ở trang chủ và trang giới thiệu) */
function exam_ring(): string {
    $exam = strtotime(setting('exam_date') . ' 07:30') ?: time();
    $days = max(0, (int)ceil(($exam - time()) / 86400));
    $pct = max(0.04, min(1, 1 - $days / 365));
    $circ = 2 * M_PI * 46;
    $dash = round($circ * $pct, 1) . ' ' . round($circ, 1);
    return '<div class="dh-ring" role="img" aria-label="Còn ' . $days . ' ngày tới kỳ thi">'
        . '<svg viewBox="0 0 110 110" aria-hidden="true"><circle cx="55" cy="55" r="46" class="ring-bg"/><circle cx="55" cy="55" r="46" class="ring-fg" stroke-dasharray="' . $dash . '"/></svg>'
        . '<div class="ring-txt"><b>' . $days . '</b><span>ngày nữa</span></div>'
        . '<p class="ring-cap">' . e(setting('exam_label')) . '</p></div>';
}

function top_subjects(): array {
    return rows("SELECT subject, COUNT(*) n FROM documents WHERE status = 'approved' GROUP BY subject ORDER BY n DESC LIMIT 6");
}

/** Hàng nhãn môn học có số tài liệu, bấm vào mở mục Tài liệu của môn đó */
function subject_row(array $subjects): string {
    if (!$subjects) return '';
    $h = '<nav class="subject-row" aria-label="Tài liệu theo môn">';
    foreach ($subjects as $s) {
        $tone = SUBJECT_TONES[$s['subject']] ?? 'blue';
        $h .= '<a class="subj tone-' . $tone . '" href="/tai-lieu?mon=' . e(rawurlencode($s['subject'])) . '">' . e($s['subject']) . '<small>' . (int)$s['n'] . '</small></a>';
    }
    return $h . '<a class="subj more" href="/tai-lieu">Tất cả ' . icon('chevron-right', 14) . '</a></nav>';
}

/** Khối đầu trang chủ: lời chào, vòng đếm ngược ngày thi, lối tắt hành động, các ô số liệu và môn học */
function hub_hero(array $u): string {
    $waiting = (int)val('SELECT COUNT(*) FROM threads WHERE is_hidden = 0 AND reply_count = 0');
    $docs = (int)val("SELECT COUNT(*) FROM documents WHERE status = 'approved'");
    $docsNew = (int)val("SELECT COUNT(*) FROM documents WHERE status = 'approved' AND created_at > ?", [time() - 7 * 86400]);
    $clubs = (int)val('SELECT COUNT(*) FROM clubs WHERE is_active = 1');
    $unread = (int)val('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0', [$u['id']]);
    $subjects = top_subjects();

    $h = '<section class="dh" aria-label="Tổng quan hôm nay"><div class="dh-in">'
        . '<div class="dh-copy"><p class="dh-kicker">' . e(vn_weekday()) . '</p>'
        . '<h1>' . e(greeting()) . ', <span>' . e(first_name($u['display_name'])) . '</span></h1>'
        . '<p class="dh-lead">' . ($waiting ? 'Có <b>' . $waiting . ' câu hỏi</b> đang chờ người giải. Bạn giúp một câu nhé?' : 'Hôm nay bạn muốn ôn gì? Hỏi bài, tìm đề hay chia sẻ tài liệu.') . '</p>'
        . '<div class="dh-actions"><a class="dh-btn pri" href="/#dang-bai" data-new-post>' . icon('plus', 18) . 'Đăng bài</a>'
        . '<a class="dh-btn" href="/dien-dan">' . icon('forum', 18) . 'Hỏi bài</a>'
        . '<a class="dh-btn" href="/tai-lieu">' . icon('book', 18) . 'Tìm đề</a></div></div>'
        . exam_ring()
        . '</div></section>';

    $tile = fn($href, $ico, $num, $label, $tone) => '<a class="stat-tile tone-' . $tone . '" href="' . $href . '"><span class="st-ico">' . icon($ico, 20) . '</span><b>' . $num . '</b><span>' . $label . '</span></a>';
    $h .= '<div class="stat-row">'
        . $tile('/dien-dan', 'forum', $waiting, 'câu hỏi chờ giải', 'blue')
        . $tile('/tai-lieu', 'book', $docs, 'đề và tài liệu' . ($docsNew ? ' · <em>+' . $docsNew . ' mới</em>' : ''), 'amber')
        . $tile('/cau-lac-bo', 'grid', $clubs, 'câu lạc bộ', 'teal')
        . $tile('/thong-bao', 'bell', $unread, 'thông báo chưa đọc', 'violet')
        . '</div>';

    $h .= subject_row($subjects);
    return $h;
}

function feed_page(): never {
    $u = user();
    $before = to_int(qs('truoc'), 0);
    [$posts, $x] = feed_posts('p.is_hidden = 0' . ($before ? ' AND p.id < ?' : ''), $before ? [$before] : []);
    if (is_ajax()) { echo render_post_list($posts, $x, '/'); throw new Done(); }
    start(); ?>
<div class="hub-top"><?= hub_hero($u) ?></div>
<div class="hub">
  <div class="hub-main">
    <?= composer() ?>
    <div class="feed-list" data-feed>
      <?= $posts ? render_post_list($posts, $x, '/') : '<div class="card">' . empty_state($before ? 'Bạn đã xem hết bài viết rồi 🎉' : 'Bảng tin còn trống. Hãy đăng bài đầu tiên để chào mọi người nhé!') . '</div>' ?>
    </div>
  </div>
  <aside class="hub-side"><?= explore_panel(false) ?></aside>
</div>
<?php end_render(['active' => 'home', 'title' => 'Bảng tin', 'wide' => true]);
}

// ------------------------------------------------------------------ Đăng bài
function notify_mentions(string $body, array $author, string $link): void {
    $names = extract_mentions($body);
    if (!$names) return;
    $in = implode(',', array_fill(0, count($names), '?'));
    foreach (rows("SELECT id FROM users WHERE username IN ($in) AND id != ? AND is_banned = 0", array_merge($names, [$author['id']])) as $m) {
        notify((int)$m['id'], $author['display_name'] . ' đã nhắc đến bạn trong một ' . (str_contains($link, '#bl-') ? 'bình luận' : 'bài viết') . '.', $link);
    }
}
function save_post_tags(int $postId, string $body, int $time): void {
    run('DELETE FROM post_tags WHERE post_id = ?', [$postId]);
    foreach (extract_tags($body) as $t) run('INSERT IGNORE INTO post_tags(post_id, tag, created_at) VALUES (?,?,?)', [$postId, mb_substr($t, 0, 50), $time]);
}

post('/bai-viet', function () {
    $u = require_user();
    $body = trim_str(b('body'), 5000);
    $files = uploaded_list('media');
    $rawPoll = is_array($_POST['poll'] ?? null) ? $_POST['poll'] : [];
    $poll = array_values(array_filter(array_map(fn($o) => trim_str($o, 120), $rawPoll), fn($o) => $o !== ''));
    $poll = array_slice(array_values(array_unique($poll)), 0, 4);
    $bg = isset(POST_BGS[b('bg')]) ? b('bg') : null;
    if (count($poll) === 1) redirect('/', 'Bình chọn cần ít nhất 2 phương án.', 'error');
    if ($body === '' && !$files) redirect('/', 'Hãy viết gì đó hoặc chọn ảnh/video trước khi đăng.', 'error');
    if (count($files) > POST_MAX_IMAGES) redirect('/', 'Mỗi bài viết tối đa ' . POST_MAX_IMAGES . ' ảnh.', 'error');
    if ($bad = find_banned($body . ' ' . implode(' ', $poll))) redirect('/', 'Bài viết có từ ngữ không phù hợp (' . implode(', ', $bad) . '). Vui lòng sửa lại.', 'error');
    if (!rate_limit('post:' . $u['id'], 10, 600)) redirect('/', 'Bạn đăng bài quá nhanh. Vui lòng thử lại sau ' . rate_wait('post:' . $u['id'], 600) . '.', 'error');
    $kinds = array_map('media_kind', $files);
    if (in_array('video', $kinds, true) && count($files) > 1) redirect('/', 'Mỗi bài chỉ đăng 1 video (không kèm ảnh khác).', 'error');
    $images = []; $video = null;
    foreach ($files as $i => $f) {
        if ($kinds[$i] === 'video') { [$rel, $err] = save_video($f); $video = $rel; }
        else { [$rel, $err] = save_image($f, 'post'); if ($rel) $images[] = $rel; }
        if ($err) { foreach ($images as $s) delete_media($s); delete_media($video); redirect('/', $err, 'error'); }
    }
    if ($images || $video || mb_strlen($body) > 160) $bg = null; // nền màu chỉ dành cho trạng thái chữ ngắn
    $id = tx(function () use ($u, $body, $images, $video, $bg, $poll) {
        run('INSERT INTO posts(user_id, body, images, video, bg, created_at) VALUES (?,?,?,?,?,?)', [$u['id'], $body, $images ? json_encode($images) : null, $video, $bg, time()]);
        $id = last_id();
        foreach ($poll as $i => $o) run('INSERT INTO poll_options(post_id, idx, text) VALUES (?,?,?)', [$id, $i, $o]);
        return $id;
    });
    save_post_tags($id, $body, time());
    notify_mentions($body, $u, '/bai-viet/' . $id);
    redirect('/#bv-' . $id, 'Đã đăng bài viết.');
});

get('/bai-viet/:id', function () {
    require_user(false);
    $id = to_int(param('id'));
    $p = load_post($id);
    if (!$p || !can_see_post($p)) throw new HttpError(404, 'Bài viết không tồn tại hoặc đã bị gỡ.');
    [, $x] = feed_posts('p.id = ?', [$id], 1);
    $hidden = is_mod() ? '' : ' AND c.is_hidden = 0';
    $ctx = $x[$id] ?? [];
    $ctx['comments'] = rows('SELECT c.*, ' . user_cols('u') . " FROM post_comments c LEFT JOIN users u ON u.id = c.user_id WHERE c.post_id = ?$hidden ORDER BY c.id", [$id]);
    render('<div class="container feed-single"><p class="crumbs"><a href="/">← Về bảng tin</a></p><div id="binh-luan"></div>' . post_card($p, $ctx, true) . '</div>',
        ['title' => 'Bài viết của ' . ($p['u_display_name'] ?? 'thành viên'), 'description' => excerpt($p['body'], 160), 'active' => 'home']);
});

get('/hashtag/:tag', function () {
    require_user(false);
    $tag = mb_substr(mb_strtolower(rawurldecode(param('tag'))), 0, 50);
    $before = to_int(qs('truoc'), 0);
    [$posts, $x] = feed_posts('p.is_hidden = 0 AND t.tag = ?' . ($before ? ' AND p.id < ?' : ''), $before ? [$tag, $before] : [$tag], FEED_PAGE, 'JOIN post_tags t ON t.post_id = p.id');
    $base = '/hashtag/' . rawurlencode($tag);
    if (is_ajax()) { echo render_post_list($posts, $x, $base); throw new Done(); }
    $count = (int)val('SELECT COUNT(*) FROM post_tags WHERE tag = ?', [$tag]);
    render('<div class="hub"><div class="hub-main"><div class="tag-hero"><span>#</span><div><h1>' . e($tag) . '</h1><p>' . $count . ' bài viết</p></div></div>'
        . '<div class="feed-list" data-feed>' . ($posts ? render_post_list($posts, $x, $base) : '<div class="card">' . empty_state('Chưa có bài viết nào với hashtag này.') . '</div>') . '</div></div>'
        . '<aside class="hub-side">' . explore_panel() . '</aside></div>', ['title' => '#' . $tag, 'wide' => true]);
});

get('/bai-viet/:id/sua', function () {
    require_user();
    $p = load_post(to_int(param('id')));
    if (!$p) throw new HttpError(404);
    if (!(uid() === (int)$p['user_id'] || is_mod())) throw new HttpError(403);
    render('<div class="container narrow"><form class="card form" method="post" action="/bai-viet/' . (int)$p['id'] . '/sua"><h1>Sửa bài viết</h1>' . csrf_field()
        . '<textarea name="body" rows="8" maxlength="5000" data-counter>' . e($p['body']) . '</textarea>'
        . ((post_images($p['images']) || $p['video']) ? '<p class="small muted">Ảnh/video trong bài giữ nguyên.</p>' : '')
        . '<div class="form-actions"><button class="btn">Lưu</button><a class="btn btn-ghost" href="/bai-viet/' . (int)$p['id'] . '">Huỷ</a></div></form></div>', ['title' => 'Sửa bài viết']);
});
post('/bai-viet/:id/sua', function () {
    require_user();
    $p = load_post(to_int(param('id')));
    if (!$p) throw new HttpError(404);
    if (!(uid() === (int)$p['user_id'] || is_mod())) throw new HttpError(403);
    $body = trim_str(b('body'), 5000);
    if ($body === '' && !post_images($p['images']) && !$p['video']) back('/', 'Bài viết không được để trống.', 'error');
    if ($bad = find_banned($body)) back('/', 'Bài viết có từ ngữ không phù hợp (' . implode(', ', $bad) . ').', 'error');
    run('UPDATE posts SET body = ?, updated_at = ? WHERE id = ?', [$body, time(), $p['id']]);
    save_post_tags((int)$p['id'], $body, (int)$p['created_at']);
    if (uid() !== (int)$p['user_id']) audit(uid(), 'edit_post', '#' . $p['id']);
    redirect('/bai-viet/' . $p['id'], 'Đã lưu bài viết.');
});
post('/bai-viet/:id/xoa', function () {
    require_user(false);
    $p = load_post(to_int(param('id')));
    if (!$p) throw new HttpError(404);
    if (!(uid() === (int)$p['user_id'] || is_mod())) throw new HttpError(403);
    $cm = rows('SELECT media FROM post_comments WHERE post_id = ? AND media IS NOT NULL', [$p['id']]);
    run('DELETE FROM posts WHERE id = ?', [$p['id']]);
    foreach (post_images($p['images']) as $img) delete_media($img);
    delete_media($p['video']);
    foreach ($cm as $c) delete_media($c['media']);
    if (uid() !== (int)$p['user_id']) {
        audit(uid(), 'delete_post', '#' . $p['id'] . ' ' . excerpt($p['body'], 80));
        notify($p['user_id'] ? (int)$p['user_id'] : null, 'Một bài viết của bạn đã bị Ban quản trị gỡ do vi phạm nội quy.', '/noi-quy');
    }
    redirect('/', 'Đã xoá bài viết.');
});
post('/bai-viet/:id/an', function () {
    require_mod();
    $p = load_post(to_int(param('id')));
    if (!$p) throw new HttpError(404);
    run('UPDATE posts SET is_hidden = 1 - is_hidden WHERE id = ?', [$p['id']]);
    audit(uid(), (int)$p['is_hidden'] ? 'unhide_post' : 'hide_post', '#' . $p['id']);
    if (!(int)$p['is_hidden'] && $p['user_id']) notify((int)$p['user_id'], 'Một bài viết của bạn đã bị ẩn do vi phạm nội quy cộng đồng.', '/noi-quy');
    redirect('/bai-viet/' . $p['id'], (int)$p['is_hidden'] ? 'Đã hiện lại bài viết.' : 'Đã ẩn bài viết.');
});

// ------------------------------------------------------------------ Cảm xúc & bình chọn
post('/cam-xuc', function () {
    if (!user() && is_ajax()) json_out(['ok' => false, 'login' => true], 401);
    $u = require_user();
    $p = load_post(to_int(b('post_id')));
    if (!$p || !can_see_post($p)) throw new HttpError(404);
    $kind = isset(REACTIONS[b('kind')]) ? b('kind') : 'love';
    if (!rate_limit('react:' . $u['id'], 90, 60)) throw new HttpError(429);
    $cur = val('SELECT kind FROM reactions WHERE user_id = ? AND post_id = ?', [$u['id'], $p['id']]);
    if ($cur === $kind) { run('DELETE FROM reactions WHERE user_id = ? AND post_id = ?', [$u['id'], $p['id']]); $mine = null; }
    else {
        run('INSERT INTO reactions(user_id, post_id, kind, created_at) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE kind = VALUES(kind), created_at = VALUES(created_at)', [$u['id'], $p['id'], $kind, time()]);
        $mine = $kind;
        if (!$cur && $p['user_id'] && (int)$p['user_id'] !== (int)$u['id'] && rate_limit('reactnotif:' . $u['id'] . ':' . $p['id'], 1, 86400)) {
            notify((int)$p['user_id'], $u['display_name'] . ' đã thả ' . REACTIONS[$kind][0] . ' vào bài viết của bạn.', '/bai-viet/' . $p['id'], false);
        }
    }
    run('UPDATE posts SET like_count = (SELECT COUNT(*) FROM reactions WHERE post_id = ?) WHERE id = ?', [$p['id'], $p['id']]);
    $counts = [];
    foreach (rows('SELECT kind, COUNT(*) n FROM reactions WHERE post_id = ? GROUP BY kind', [$p['id']]) as $r) $counts[$r['kind']] = (int)$r['n'];
    if (is_ajax()) json_out(['ok' => true, 'mine' => $mine, 'emoji' => $mine ? REACTIONS[$mine][0] : icon('heart', 19), 'label' => $mine ? REACTIONS[$mine][1] : 'Thích', 'summary' => reaction_summary($counts)]);
    back('/#bv-' . $p['id']);
});
post('/binh-chon', function () {
    if (!user() && is_ajax()) json_out(['ok' => false, 'login' => true], 401);
    $u = require_user();
    $p = load_post(to_int(b('post_id')));
    if (!$p || !can_see_post($p)) throw new HttpError(404);
    $idx = to_int(b('idx'), -1);
    if (!val('SELECT 1 FROM poll_options WHERE post_id = ? AND idx = ?', [$p['id'], $idx])) throw new HttpError(400);
    tx(function () use ($p, $u, $idx) {
        $old = val('SELECT idx FROM poll_votes WHERE post_id = ? AND user_id = ? FOR UPDATE', [$p['id'], $u['id']]);
        if ($old !== null && (int)$old === $idx) return;
        if ($old !== null) {
            run('UPDATE poll_options SET votes = GREATEST(0, CAST(votes AS SIGNED) - 1) WHERE post_id = ? AND idx = ?', [$p['id'], (int)$old]);
            run('UPDATE poll_votes SET idx = ?, created_at = ? WHERE post_id = ? AND user_id = ?', [$idx, time(), $p['id'], $u['id']]);
        } else run('INSERT INTO poll_votes(post_id, user_id, idx, created_at) VALUES (?,?,?,?)', [$p['id'], $u['id'], $idx, time()]);
        run('UPDATE poll_options SET votes = votes + 1 WHERE post_id = ? AND idx = ?', [$p['id'], $idx]);
    });
    $html = poll_html($p, rows('SELECT * FROM poll_options WHERE post_id = ? ORDER BY idx', [$p['id']]), $idx);
    if (is_ajax()) json_out(['ok' => true, 'html' => $html]);
    back('/#bv-' . $p['id']);
});

// ------------------------------------------------------------------ Bình luận (kèm ảnh/video)
post('/bai-viet/:id/binh-luan', function () {
    $u = require_user();
    $p = load_post(to_int(param('id')));
    if (!$p || !can_see_post($p)) throw new HttpError(404);
    $body = trim_str(b('body'), 2000);
    $back = '/bai-viet/' . $p['id'] . '#binh-luan';
    $fail = function (string $m) use ($back) { if (is_ajax()) json_out(['ok' => false, 'error' => $m], 400); redirect($back, $m, 'error'); };
    $file = $_FILES['media'] ?? null;
    $hasFile = is_array($file) && !is_array($file['name'] ?? null) && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    if ($body === '' && !$hasFile) $fail('Bình luận trống.');
    if ($bad = find_banned($body)) $fail('Bình luận có từ ngữ không phù hợp (' . implode(', ', $bad) . ').');
    if (!rate_limit('pcomment:' . $u['id'], 20, 300)) $fail('Bạn bình luận quá nhanh, vui lòng chờ một chút.');
    $media = null; $mtype = null;
    if ($hasFile) {
        $mtype = media_kind($file);
        [$media, $err] = $mtype === 'video' ? save_video($file) : save_image($file, 'post');
        if ($err) $fail($err);
    }
    $id = tx(function () use ($p, $u, $body, $media, $mtype) {
        run('INSERT INTO post_comments(post_id, user_id, body, media, media_type, created_at) VALUES (?,?,?,?,?,?)', [$p['id'], $u['id'], $body, $media, $media ? $mtype : null, time()]);
        $id = last_id();
        run('UPDATE posts SET comment_count = comment_count + 1 WHERE id = ?', [$p['id']]);
        return $id;
    });
    $link = '/bai-viet/' . $p['id'] . '#bl-' . $id;
    $preview = $body !== '' ? '“' . excerpt($body, 60) . '”' : ($mtype === 'video' ? '(một video)' : '(một ảnh)');
    if ($p['user_id'] && (int)$p['user_id'] !== (int)$u['id']) notify((int)$p['user_id'], $u['display_name'] . ' đã bình luận về bài viết của bạn: ' . $preview, $link);
    foreach (rows('SELECT DISTINCT user_id FROM post_comments WHERE post_id = ? AND user_id NOT IN (?, ?) LIMIT 10', [$p['id'], $u['id'], (int)$p['user_id']]) as $o) {
        notify((int)$o['user_id'], $u['display_name'] . ' cũng đã bình luận về bài viết bạn quan tâm.', $link, false);
    }
    notify_mentions($body, $u, $link);
    if (is_ajax()) {
        $c = row('SELECT c.*, ' . user_cols('u') . ' FROM post_comments c LEFT JOIN users u ON u.id = c.user_id WHERE c.id = ?', [$id]);
        json_out(['ok' => true, 'html' => comment_html($c, $p), 'count' => (int)$p['comment_count'] + 1]);
    }
    redirect($link);
});
post('/binh-luan-bai/:id/xoa', function () {
    require_user(false);
    $c = row('SELECT c.*, p.user_id post_owner FROM post_comments c JOIN posts p ON p.id = c.post_id WHERE c.id = ?', [to_int(param('id'))]);
    if (!$c) throw new HttpError(404);
    if (!(uid() === (int)$c['user_id'] || uid() === (int)$c['post_owner'] || is_mod())) throw new HttpError(403);
    tx(function () use ($c) {
        run('DELETE FROM post_comments WHERE id = ?', [$c['id']]);
        if (!(int)$c['is_hidden']) run('UPDATE posts SET comment_count = GREATEST(0, CAST(comment_count AS SIGNED) - 1) WHERE id = ?', [$c['post_id']]);
    });
    delete_media($c['media']);
    if (uid() !== (int)$c['user_id']) audit(uid(), 'delete_post_comment', '#' . $c['id']);
    back('/bai-viet/' . $c['post_id'], 'Đã xoá bình luận.');
});

// ------------------------------------------------------------------ Thông báo (API cho ô thả xuống)
get('/api/thong-bao', function () {
    if (!user()) json_out(['ok' => false, 'login' => true], 401);
    $items = rows('SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 15', [uid()]);
    $html = '';
    foreach ($items as $n) {
        $html .= '<a class="nd-item' . ($n['is_read'] ? '' : ' unread') . '" href="' . e(safe_local($n['link'] ?: '/thong-bao')) . '"><span>' . e($n['text']) . '</span><small>' . e(time_ago($n['created_at'])) . '</small></a>';
    }
    json_out(['ok' => true, 'html' => $html ?: '<p class="nd-empty">Chưa có thông báo nào.</p>', 'unread' => (int)val('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0', [uid()])]);
});
post('/api/thong-bao/da-doc', function () {
    if (!user()) json_out(['ok' => false], 401);
    run('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0', [uid()]);
    json_out(['ok' => true]);
});
get('/api/dem', function () {
    if (!user()) json_out(['ok' => false], 401);
    json_out(['ok' => true, 'unread' => (int)val('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0', [uid()])]);
});

// ------------------------------------------------------------------ Menu (điện thoại)
get('/menu', function () {
    $u = user();
    $tiles = [['/', 'home', 'Trang chủ'], ['/dien-dan', 'forum', 'Hỏi đáp'], ['/tai-lieu', 'book', 'Tài liệu ôn thi'], ['/cau-lac-bo', 'grid', 'Câu lạc bộ'],
        ['/cuu-hoc-sinh', 'cap', 'Cựu học sinh'], ['/confession', 'mail', 'Confession'], ['/tin-tuc', 'megaphone', 'Bảng tin'], ['/tim-kiem', 'search', 'Tìm kiếm'],
        ['/gioi-thieu', 'info', 'Giới thiệu'], ['/noi-quy', 'file', 'Nội quy'], ['/quyen-rieng-tu', 'lock', 'Quyền riêng tư'], ['/ho-tro', 'help', 'Cần giúp đỡ'], ['/cai-ung-dung', 'download', 'Cài ứng dụng']];
    if ($u) array_splice($tiles, 1, 0, [['/thong-bao', 'bell', 'Thông báo'], ['/tai-lieu/cua-toi', 'folder', 'Tài liệu của tôi'], ['/tai-khoan', 'settings', 'Cài đặt']]);
    if (is_mod()) $tiles[] = ['/quan-tri', 'shield', 'Quản trị'];
    $h = '<div class="container narrow">';
    $h .= $u ? '<a class="card menu-me" href="/thanh-vien/' . e(rawurlencode($u['username'])) . '">' . avatar($u, 'lg') . '<div><strong>' . e($u['display_name']) . '</strong><small class="muted">Xem trang cá nhân của bạn</small></div></a>'
        : '<div class="card center"><p>Tham gia cộng đồng ' . e(brand()) . '</p><a class="btn" href="/dang-ky">Đăng ký</a> <a class="btn btn-ghost" href="/dang-nhap">Đăng nhập</a></div>';
    $h .= '<div class="menu-grid">';
    foreach ($tiles as [$href, $ico, $label]) $h .= '<a class="menu-tile" href="' . $href . '">' . icon($ico, 22) . '<span>' . e($label) . '</span></a>';
    $h .= '</div><button type="button" class="btn btn-ghost btn-block" data-theme-toggle>Đổi giao diện sáng / tối</button>';
    if ($u) $h .= '<form method="post" action="/dang-xuat">' . csrf_field() . '<button class="btn btn-ghost btn-block">Đăng xuất</button></form>';
    render($h . '</div>', ['title' => 'Menu', 'active' => 'menu']);
});
