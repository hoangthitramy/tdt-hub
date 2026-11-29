<?php
declare(strict_types=1);

const DOC_STATUS = ['pending' => ['Chờ duyệt', 'tag-warn'], 'approved' => ['Đã duyệt', 'tag-ok'], 'rejected' => ['Bị từ chối', 'tag-bad']];
function status_tag(string $s): string { return '<span class="tag ' . DOC_STATUS[$s][1] . '">' . DOC_STATUS[$s][0] . '</span>'; }
function file_ext(?string $name): string { return strtolower(pathinfo((string)$name, PATHINFO_EXTENSION)); }
function file_icon(array $d): string {
    if ($d['external_url'] && !$d['file_path']) return '🔗';
    return ['pdf' => '📕', 'doc' => '📘', 'docx' => '📘', 'ppt' => '📙', 'pptx' => '📙', 'xls' => '📗', 'xlsx' => '📗', 'zip' => '🗜️', 'rar' => '🗜️', 'png' => '🖼️', 'jpg' => '🖼️', 'jpeg' => '🖼️'][file_ext($d['file_name'])] ?? '📄';
}
function check_magic(string $ext, string $head): bool {
    $s = fn(string $bytes) => str_starts_with($head, $bytes);
    return match ($ext) {
        'pdf' => $s('%PDF-'),
        'png' => $s("\x89PNG"),
        'jpg', 'jpeg' => $s("\xFF\xD8\xFF"),
        'docx', 'pptx', 'xlsx', 'zip' => $s("PK\x03\x04"),
        'doc', 'ppt', 'xls' => $s("\xD0\xCF\x11\xE0"),
        'rar' => $s('Rar!'),
        'txt' => !str_contains($head, "\0"),
        default => false,
    };
}
function can_view_doc(array $d): bool { return $d['status'] === 'approved' || is_mod() || (user() && uid() === (int)$d['user_id']); }

function doc_form(array $v, string $error, string $action, string $heading, bool $editing = false): never {
    $max = max_upload_mb();
    start(); ?>
<div class="container narrow"><form class="card form" method="post" action="<?= e($action) ?>" enctype="multipart/form-data">
  <h1><?= e($heading) ?></h1>
  <p class="muted">Tài liệu sẽ được Ban quản trị duyệt trước khi hiển thị công khai. Vui lòng chỉ chia sẻ tài liệu bạn có quyền chia sẻ và ghi rõ nguồn.</p>
  <?= flash_box($error) ?>
  <?= csrf_field() ?>
  <?= field('Tên tài liệu *', '<input name="title" required minlength="5" maxlength="150" value="' . e($v['title'] ?? '') . '" placeholder="VD: Đề thi thử TN THPT 2026 môn Toán – Sở GD&ĐT Thanh Hóa (có đáp án)">') ?>
  <div class="row-3">
    <?= field('Môn học *', '<select name="subject" required>' . options(SUBJECTS, $v['subject'] ?? '', '— Chọn môn —') . '</select>') ?>
    <?= field('Khối / Mục đích *', '<select name="grade" required>' . options(GRADES, $v['grade'] ?? '', '— Chọn —') . '</select>') ?>
    <?= field('Loại tài liệu *', '<select name="doc_type" required>' . options(DOC_TYPES, $v['doc_type'] ?? '', '— Chọn loại —') . '</select>') ?>
  </div>
  <?= field('Mô tả & nguồn', '<textarea name="description" rows="5" maxlength="3000" placeholder="Nội dung chính, có đáp án/lời giải không, nguồn tài liệu (tác giả, trường, sở…)">' . e($v['description'] ?? '') . '</textarea>') ?>
  <?php if ($editing): ?>
    <p class="small muted">Tệp hiện tại: <?= e($v['file_name'] ?: ($v['external_url'] ?: '—')) ?> (không thay đổi khi sửa thông tin).</p>
  <?php else: ?>
  <fieldset class="upload-box">
    <legend>Tệp tài liệu</legend>
    <?= field('Tải tệp lên', '<input type="file" name="file" accept=".' . implode(',.', array_keys(ALLOWED_EXT)) . '" data-max-mb="' . $max . '">', "PDF, Word, PowerPoint, Excel, ảnh, ZIP/RAR – tối đa $max MB. Khuyến khích dùng PDF. Tệp lớn hơn hãy tải lên Google Drive rồi dán liên kết.") ?>
    <div class="or">hoặc</div>
    <?= field('Liên kết ngoài (Google Drive, OneDrive, YouTube…)', '<input type="url" name="external_url" maxlength="500" value="' . e($v['external_url'] ?? '') . '" placeholder="https://drive.google.com/…">', 'Nhớ bật quyền “Bất kỳ ai có đường liên kết đều xem được”.') ?>
  </fieldset>
  <?php endif; ?>
  <label class="check"><input type="checkbox" name="confirm" value="1" required> Tôi xác nhận tài liệu không vi phạm bản quyền và không chứa nội dung độc hại.</label>
  <div class="form-actions"><button class="btn"><?= $editing ? 'Lưu thay đổi' : 'Gửi tài liệu' ?></button><a class="btn btn-ghost" href="/tai-lieu">Huỷ</a></div>
</form></div>
<?php end_render(['title' => $heading, 'active' => 'docs', 'status' => $error ? 400 : 200]);
}
function read_doc_meta(): array {
    return ['title' => trim_str(b('title'), 150), 'description' => trim_str(b('description'), 3000), 'subject' => b('subject'),
        'grade' => b('grade'), 'doc_type' => b('doc_type'), 'external_url' => trim_str(b('external_url'), 500)];
}
function doc_meta_error(array $v): ?string {
    if (mb_strlen($v['title']) < 5) return 'Tên tài liệu cần ít nhất 5 ký tự.';
    if (!in_array($v['subject'], SUBJECTS, true)) return 'Vui lòng chọn môn học.';
    if (!in_array($v['grade'], GRADES, true)) return 'Vui lòng chọn khối / mục đích.';
    if (!in_array($v['doc_type'], DOC_TYPES, true)) return 'Vui lòng chọn loại tài liệu.';
    $bad = find_banned($v['title'] . ' ' . $v['description']);
    if ($bad) return 'Nội dung có từ ngữ không phù hợp (' . implode(', ', $bad) . ').';
    return null;
}

get('/tai-lieu', function () {
    $f = ['mon' => qs('mon'), 'lop' => qs('lop'), 'loai' => qs('loai'), 'q' => mb_substr(qs('q'), 0, 100), 'sx' => qs('sap-xep')];
    $where = ["d.status = 'approved'"]; $p = [];
    if (in_array($f['mon'], SUBJECTS, true)) { $where[] = 'd.subject = ?'; $p[] = $f['mon']; }
    if (in_array($f['lop'], GRADES, true)) { $where[] = 'd.grade = ?'; $p[] = $f['lop']; }
    if (in_array($f['loai'], DOC_TYPES, true)) { $where[] = 'd.doc_type = ?'; $p[] = $f['loai']; }
    if (mb_strlen($f['q']) >= 2) { $where[] = '(d.title LIKE ? OR d.description LIKE ?)'; $l = like_escape($f['q']); $p[] = $l; $p[] = $l; }
    $order = $f['sx'] === 'tai-nhieu' ? 'd.downloads DESC' : ($f['sx'] === 'yeu-thich' ? 'd.like_count DESC' : 'd.created_at DESC');
    $W = implode(' AND ', $where);
    $total = (int)val("SELECT COUNT(*) FROM documents d WHERE $W", $p);
    $pg = paginate($total, 24);
    $docs = rows('SELECT d.*, ' . user_cols('u') . " FROM documents d LEFT JOIN users u ON u.id = d.user_id WHERE $W ORDER BY $order, d.id DESC LIMIT ? OFFSET ?", array_merge($p, [$pg['limit'], $pg['offset']]));
    $counts = [];
    foreach (rows("SELECT subject, COUNT(*) n FROM documents WHERE status='approved' GROUP BY subject") as $x) $counts[$x['subject']] = (int)$x['n'];
    $link = function ($k, $v) { $q = $_GET; unset($q['trang']); if ($v) $q[$k] = $v; else unset($q[$k]); $s = http_build_query($q); return e('/tai-lieu' . ($s ? '?' . $s : '')); };
    start(); ?>
<div class="container">
  <?= page_head('📚 Tài liệu ôn thi', 'Do học sinh chia sẻ cho nhau, được kiểm duyệt trước khi đăng – hãy đối chiếu thêm với thầy cô', '<a class="btn" href="/tai-lieu/dang">+ Chia sẻ tài liệu</a>') ?>
  <div class="docs-layout">
    <aside class="card filter-box">
      <h3>Môn học</h3>
      <ul class="filter-list">
        <li><a class="<?= !$f['mon'] ? 'active' : '' ?>" href="<?= $link('mon', '') ?>">Tất cả môn</a></li>
        <?php foreach (SUBJECTS as $s): ?><li><a class="<?= $f['mon'] === $s ? 'active' : '' ?>" href="<?= $link('mon', $s) ?>"><?= e($s) ?><span><?= $counts[$s] ?? 0 ?></span></a></li><?php endforeach; ?>
      </ul>
    </aside>
    <div>
      <form class="card filter-bar" method="get" action="/tai-lieu">
        <?= $f['mon'] ? '<input type="hidden" name="mon" value="' . e($f['mon']) . '">' : '' ?>
        <input type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Tìm theo tên tài liệu…">
        <select name="lop" data-autosubmit><?= options(GRADES, $f['lop'], 'Mọi khối') ?></select>
        <select name="loai" data-autosubmit><?= options(DOC_TYPES, $f['loai'], 'Mọi loại') ?></select>
        <select name="sap-xep" data-autosubmit><?= options(['' => 'Mới nhất', 'tai-nhieu' => 'Tải nhiều nhất', 'yeu-thich' => 'Được thích nhiều'], $f['sx']) ?></select>
        <button class="btn btn-sm">Lọc</button>
      </form>
      <p class="small muted"><?= $total ?> tài liệu<?= $f['mon'] ? ' môn ' . e($f['mon']) : '' ?></p>
      <?php if ($docs): ?><div class="doc-list"><?php foreach ($docs as $d): ?><a class="doc-item card" href="/tai-lieu/<?= (int)$d['id'] ?>">
        <span class="doc-icon"><?= file_icon($d) ?></span>
        <span class="doc-body"><strong><?= e($d['title']) ?></strong>
          <span class="small muted"><span class="tag"><?= e($d['subject']) ?></span> <?= e($d['grade'] . ' · ' . $d['doc_type']) ?></span>
          <span class="small muted"><?= e($d['u_display_name'] ?: 'Ẩn danh') ?> · <?= fmt_date($d['created_at']) ?> · ⬇ <?= (int)$d['downloads'] ?> · ♥ <?= (int)$d['like_count'] ?><?= $d['file_size'] ? ' · ' . format_bytes($d['file_size']) : '' ?></span>
        </span></a><?php endforeach; ?></div>
      <?php else: echo empty_state('Chưa có tài liệu phù hợp.', '<a class="btn btn-sm" href="/tai-lieu/dang">Chia sẻ tài liệu đầu tiên</a>'); endif; ?>
      <?= pager($pg) ?>
    </div>
  </div>
</div>
<?php end_render(['title' => 'Tài liệu ôn thi THPT', 'active' => 'docs', 'description' => 'Kho tài liệu ôn thi tốt nghiệp THPT, đề thi thử, chuyên đề các môn do học sinh và thầy cô THPT Tống Duy Tân chia sẻ.']);
});

get('/tai-lieu/dang', function () { require_user(); doc_form([], '', '/tai-lieu/dang', 'Chia sẻ tài liệu'); });
post('/tai-lieu/dang', function () {
    $u = require_user();
    $v = read_doc_meta();
    $fail = fn(string $e) => doc_form($v, $e, '/tai-lieu/dang', 'Chia sẻ tài liệu');
    if ($err = doc_meta_error($v)) $fail($err);
    if (b('confirm') !== '1') $fail('Vui lòng xác nhận cam kết bản quyền.');
    $file = $_FILES['file'] ?? null;
    $hasFile = $file && is_array($file) && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    if (!$hasFile && $v['external_url'] === '') $fail('Vui lòng tải tệp lên hoặc nhập liên kết.');
    if ($v['external_url'] !== '' && !preg_match('#^https?://[^\s/]+\.[^\s]+#i', $v['external_url'])) $fail('Liên kết không hợp lệ (phải bắt đầu bằng http:// hoặc https://).');
    if (!rate_limit('upload:' . $u['id'], 15, 3600)) $fail('Bạn đã gửi nhiều tài liệu liên tiếp. Vui lòng thử lại sau ' . rate_wait('upload:' . $u['id'], 3600) . '.');

    $stored = null;
    if ($hasFile) {
        $max = max_upload_mb();
        if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) $fail("Tệp quá lớn (tối đa $max MB).");
        if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) $fail('Tải tệp thất bại, vui lòng thử lại.');
        $ext = file_ext($file['name']);
        if (!isset(ALLOWED_EXT[$ext])) $fail('Định dạng tệp không được hỗ trợ.');
        if ($file['size'] > $max * 1048576) $fail("Tệp quá lớn (tối đa $max MB).");
        $head = (string)file_get_contents($file['tmp_name'], false, null, 0, 4096);
        if (!check_magic($ext, $head)) $fail('Nội dung tệp không khớp với định dạng. Vui lòng kiểm tra lại tệp.');
        $rel = date('Y') . '/' . date('m') . '/' . token(12) . '.' . $ext;
        $abs = UPLOAD_DIR . '/' . $rel;
        if (!is_dir(dirname($abs))) @mkdir(dirname($abs), 0755, true);
        if (!move_uploaded_file($file['tmp_name'], $abs)) $fail('Không lưu được tệp trên máy chủ. Vui lòng thử lại.');
        $clean = mb_substr(preg_replace('/[\\\\\/:*?"<>|\x00-\x1f]/u', '_', basename((string)$file['name'])), 0, 150);
        $stored = ['rel' => $rel, 'name' => $clean, 'size' => (int)$file['size'], 'mime' => ALLOWED_EXT[$ext]];
    }
    $auto = is_mod();
    $now = time();
    run('INSERT INTO documents(user_id, title, description, subject, grade, doc_type, file_path, file_name, file_size, mime, external_url, status, reviewed_by, reviewed_at, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
        [$u['id'], $v['title'], $v['description'], $v['subject'], $v['grade'], $v['doc_type'], $stored['rel'] ?? null, $stored['name'] ?? null, $stored['size'] ?? null, $stored['mime'] ?? null,
         $v['external_url'] ?: null, $auto ? 'approved' : 'pending', $auto ? $u['id'] : null, $auto ? $now : null, $now]);
    $id = last_id();
    if (!$auto) foreach (rows("SELECT id FROM users WHERE role IN ('admin','mod') AND is_banned = 0") as $a) notify((int)$a['id'], '📚 Tài liệu mới chờ duyệt: ' . excerpt($v['title'], 70), '/quan-tri/tai-lieu', false);
    redirect('/tai-lieu/' . $id, $auto ? 'Đã đăng tài liệu.' : 'Cảm ơn bạn! Tài liệu đang chờ Ban quản trị duyệt (thường trong 24 giờ).');
});

get('/tai-lieu/cua-toi', function () {
    $u = require_user(false);
    $docs = rows('SELECT * FROM documents WHERE user_id = ? ORDER BY created_at DESC', [$u['id']]);
    start(); ?>
<div class="container narrow"><?= page_head('📂 Tài liệu của tôi', 'Theo dõi trạng thái duyệt các tài liệu bạn đã chia sẻ', '<a class="btn" href="/tai-lieu/dang">+ Chia sẻ tài liệu</a>') ?>
  <div class="card p0"><?php if ($docs): ?><table class="table"><thead><tr><th>Tài liệu</th><th>Trạng thái</th><th class="hide-sm">Lượt tải</th><th class="hide-sm">Ngày gửi</th></tr></thead><tbody>
    <?php foreach ($docs as $d): ?><tr><td><a href="/tai-lieu/<?= (int)$d['id'] ?>"><?= e($d['title']) ?></a><div class="small muted"><?= e($d['subject'] . ' · ' . $d['grade']) ?></div><?= $d['status'] === 'rejected' && $d['reject_reason'] ? '<div class="small text-bad">Lý do: ' . e($d['reject_reason']) . '</div>' : '' ?></td>
      <td><?= status_tag($d['status']) ?></td><td class="hide-sm"><?= (int)$d['downloads'] ?></td><td class="hide-sm"><?= fmt_date($d['created_at']) ?></td></tr><?php endforeach; ?>
  </tbody></table><?php else: echo empty_state('Bạn chưa chia sẻ tài liệu nào.'); endif; ?></div></div>
<?php end_render(['title' => 'Tài liệu của tôi', 'active' => 'docs']);
});

get('/tai-lieu/:id', function () {
    $d = row('SELECT d.*, ' . user_cols('u') . ' FROM documents d LEFT JOIN users u ON u.id = d.user_id WHERE d.id = ?', [to_int(param('id'))]);
    if (!$d || !can_view_doc($d)) throw new HttpError(404);
    $liked = user() && val("SELECT 1 FROM likes WHERE user_id = ? AND target_type='document' AND target_id = ?", [uid(), $d['id']]);
    $related = rows("SELECT id, title, grade, doc_type, downloads FROM documents WHERE status='approved' AND subject = ? AND id != ? ORDER BY downloads DESC LIMIT 6", [$d['subject'], $d['id']]);
    $ext = file_ext($d['file_name']);
    $previewable = $d['file_path'] && in_array($ext, ['pdf', 'png', 'jpg', 'jpeg'], true);
    $author = pick_user($d);
    $isOwner = user() && uid() === (int)$d['user_id'];
    $host = $d['external_url'] ? (parse_url($d['external_url'], PHP_URL_HOST) ?: $d['external_url']) : '';
    start(); ?>
<div class="container">
  <p class="crumbs"><a href="/tai-lieu">Tài liệu</a> › <a href="/tai-lieu?mon=<?= e(rawurlencode($d['subject'])) ?>"><?= e($d['subject']) ?></a></p>
  <div class="grid-2-1">
    <div>
      <article class="card">
        <?php if ($d['status'] !== 'approved'): ?><div class="flash <?= $d['status'] === 'rejected' ? 'flash-error' : 'flash-info' ?>">Trạng thái: <?= status_tag($d['status']) ?> <?= $d['reject_reason'] ? '– ' . e($d['reject_reason']) : ($d['status'] === 'pending' ? '– tài liệu chỉ hiển thị với bạn và Ban quản trị cho tới khi được duyệt.' : '') ?></div><?php endif; ?>
        <div class="doc-head"><span class="doc-icon big"><?= file_icon($d) ?></span><div><h1><?= e($d['title']) ?></h1>
          <p class="small muted"><span class="tag"><?= e($d['subject']) ?></span> <?= e($d['grade'] . ' · ' . $d['doc_type']) ?></p></div></div>
        <dl class="meta-list">
          <div><dt>Người chia sẻ</dt><dd><?= user_link($author) ?></dd></div>
          <div><dt>Ngày đăng</dt><dd><?= fmt_date($d['created_at']) ?></dd></div>
          <?= $d['file_size'] ? '<div><dt>Dung lượng</dt><dd>' . format_bytes($d['file_size']) . ' (' . e(strtoupper($ext)) . ')</dd></div>' : '' ?>
          <div><dt>Lượt tải</dt><dd><?= (int)$d['downloads'] ?></dd></div>
        </dl>
        <?= $d['description'] ? '<div class="prose">' . format_text($d['description']) . '</div>' : '' ?>
        <div class="doc-actions">
          <?= $d['file_path'] ? '<a class="btn" href="/tai-lieu/' . (int)$d['id'] . '/tai-ve">⬇ Tải xuống</a>' : '' ?>
          <?= $d['external_url'] ? '<a class="btn ' . ($d['file_path'] ? 'btn-ghost' : '') . '" href="/tai-lieu/' . (int)$d['id'] . '/tai-ve?lien-ket=1" target="_blank" rel="noopener nofollow">🔗 Mở liên kết</a>' : '' ?>
          <?= $d['status'] === 'approved' ? like_button('document', (int)$d['id'], $d['like_count'], (bool)$liked) : '' ?>
          <?php if ($isOwner || is_mod()): ?><a class="link-muted small" href="/tai-lieu/<?= (int)$d['id'] ?>/sua">✎ Sửa thông tin</a>
            <form class="inline" method="post" action="/tai-lieu/<?= (int)$d['id'] ?>/xoa" data-confirm="Xoá tài liệu này?"><?= csrf_field() ?><button class="link-btn small">🗑 Xoá</button></form><?php endif; ?>
          <?= user() && !$isOwner ? report_link('document', (int)$d['id']) : '' ?>
        </div>
        <?= $host ? '<p class="small muted">⚠️ Liên kết ngoài dẫn tới: ' . e($host) . '</p>' : '' ?>
        <?php if (is_mod() && $d['status'] === 'pending'): ?><form class="mod-bar" method="post" action="/quan-tri/tai-lieu/<?= (int)$d['id'] ?>"><?= csrf_field() ?>
          <button name="action" value="approve" class="btn btn-sm btn-ok">✔ Duyệt</button>
          <input name="reason" placeholder="Lý do từ chối (nếu có)" class="input-sm">
          <button name="action" value="reject" class="btn btn-sm btn-danger">✖ Từ chối</button></form><?php endif; ?>
      </article>
      <?php if ($previewable): ?><section class="card preview"><h3>Xem trước</h3>
        <?= $ext === 'pdf' ? '<iframe src="/tai-lieu/' . (int)$d['id'] . '/xem" title="Xem trước tài liệu" loading="lazy"></iframe>' : '<img src="/tai-lieu/' . (int)$d['id'] . '/xem" alt="' . e($d['title']) . '" loading="lazy">' ?>
      </section><?php endif; ?>
    </div>
    <aside>
      <section class="card"><h3>Cùng môn <?= e($d['subject']) ?></h3>
        <?php if ($related): ?><ul class="thread-mini"><?php foreach ($related as $x): ?><li><a class="title" href="/tai-lieu/<?= (int)$x['id'] ?>"><?= e($x['title']) ?></a><div class="small muted"><?= e($x['grade']) ?> · ⬇ <?= (int)$x['downloads'] ?></div></li><?php endforeach; ?></ul>
        <?php else: ?><p class="small muted">Chưa có tài liệu khác.</p><?php endif; ?>
      </section>
      <section class="card"><h3>Có câu hỏi về tài liệu?</h3><p class="small">Hãy hỏi trên diễn đàn để được các bạn và thầy cô giải đáp.</p><a class="btn btn-sm btn-ghost" href="/dien-dan/hoi-dap-hoc-tap/moi">Đặt câu hỏi</a></section>
    </aside>
  </div>
</div>
<?php end_render(['title' => $d['title'], 'active' => 'docs', 'description' => excerpt($d['description'] ?: ($d['doc_type'] . ' môn ' . $d['subject'] . ' – ' . $d['grade']), 160)]);
});

function send_doc_file(array $d, bool $inline): never {
    $abs = realpath(UPLOAD_DIR . '/' . $d['file_path']);
    $base = realpath(UPLOAD_DIR);
    if (!$abs || !$base || !str_starts_with($abs, $base . DIRECTORY_SEPARATOR) || !is_file($abs)) throw new HttpError(404, 'Tệp không còn tồn tại trên máy chủ.');
    header_remove('Content-Security-Policy');
    if (!($inline && $d['mime'] === 'application/pdf')) header("Content-Security-Policy: default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; frame-ancestors 'self'");
    $ascii = str_replace('"', '', (string)preg_replace('/[^\x20-\x7e]/', '_', strip_accents((string)$d['file_name'])));
    while (ob_get_level()) ob_end_clean();
    header('Content-Type: ' . ($d['mime'] ?: 'application/octet-stream'));
    header('Content-Length: ' . filesize($abs));
    header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . $ascii . '"; filename*=UTF-8\'\'' . rawurlencode((string)$d['file_name']));
    header('Cache-Control: private, max-age=3600');
    if ($_SERVER['REQUEST_METHOD'] !== 'HEAD') readfile($abs);
    throw new Done();
}
get('/tai-lieu/:id/tai-ve', function () {
    $d = row('SELECT * FROM documents WHERE id = ?', [to_int(param('id'))]);
    if (!$d || !can_view_doc($d)) throw new HttpError(404);
    if (rate_limit('dl:' . $d['id'] . ':' . (uid() ?: Ctx::$ip), 1, 6 * 3600)) run('UPDATE documents SET downloads = downloads + 1 WHERE id = ?', [$d['id']]);
    if (qs('lien-ket') === '1' || !$d['file_path']) {
        if (!$d['external_url']) throw new HttpError(404);
        header('Location: ' . $d['external_url'], true, 302);
        throw new Done();
    }
    send_doc_file($d, false);
});
get('/tai-lieu/:id/xem', function () {
    $d = row('SELECT * FROM documents WHERE id = ?', [to_int(param('id'))]);
    if (!$d || !can_view_doc($d) || !$d['file_path']) throw new HttpError(404);
    if (!in_array(file_ext($d['file_name']), ['pdf', 'png', 'jpg', 'jpeg'], true)) throw new HttpError(404);
    send_doc_file($d, true);
});

function load_owned_doc(): array {
    require_user();
    $d = row('SELECT * FROM documents WHERE id = ?', [to_int(param('id'))]);
    if (!$d) throw new HttpError(404);
    if (!(is_mod() || uid() === (int)$d['user_id'])) throw new HttpError(403);
    return $d;
}
get('/tai-lieu/:id/sua', function () { $d = load_owned_doc(); doc_form($d, '', '/tai-lieu/' . $d['id'] . '/sua', 'Sửa thông tin tài liệu', true); });
post('/tai-lieu/:id/sua', function () {
    $d = load_owned_doc();
    $v = read_doc_meta();
    if ($err = doc_meta_error($v)) doc_form(array_merge($d, $v), $err, Ctx::$path, 'Sửa thông tin tài liệu', true);
    $reset = !is_mod() && $d['status'] !== 'pending';
    run('UPDATE documents SET title=?, description=?, subject=?, grade=?, doc_type=?' . ($reset ? ", status='pending', reject_reason=NULL" : '') . ' WHERE id = ?',
        [$v['title'], $v['description'], $v['subject'], $v['grade'], $v['doc_type'], $d['id']]);
    redirect('/tai-lieu/' . $d['id'], $reset ? 'Đã lưu. Tài liệu sẽ được duyệt lại.' : 'Đã lưu thay đổi.');
});
post('/tai-lieu/:id/xoa', function () {
    $d = load_owned_doc();
    run('DELETE FROM documents WHERE id = ?', [$d['id']]);
    run("DELETE FROM likes WHERE target_type='document' AND target_id = ?", [$d['id']]);
    if ($d['file_path']) @unlink(UPLOAD_DIR . '/' . $d['file_path']);
    if (uid() !== (int)$d['user_id']) {
        audit(uid(), 'delete_document', '#' . $d['id'] . ' ' . $d['title']);
        notify($d['user_id'] ? (int)$d['user_id'] : null, 'Tài liệu “' . excerpt($d['title'], 60) . '” đã bị Ban quản trị gỡ.', '/tai-lieu/cua-toi');
    }
    redirect('/tai-lieu', 'Đã xoá tài liệu.');
});
