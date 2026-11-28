<?php
declare(strict_types=1);

const SCHEMA_VERSION = 5;

function schema_sql(): array {
    $t = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    return [
"CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(30) NOT NULL,
  email VARCHAR(120) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  display_name VARCHAR(60) NOT NULL,
  role VARCHAR(10) NOT NULL DEFAULT 'member',
  user_type VARCHAR(10) NOT NULL DEFAULT 'student',
  class_name VARCHAR(20) NULL,
  grad_year SMALLINT NULL,
  bio VARCHAR(500) NULL,
  job VARCHAR(120) NULL,
  workplace VARCHAR(120) NULL,
  university VARCHAR(120) NULL,
  contact VARCHAR(150) NULL,
  is_mentor TINYINT(1) NOT NULL DEFAULT 0,
  show_in_alumni TINYINT(1) NOT NULL DEFAULT 0,
  is_banned TINYINT(1) NOT NULL DEFAULT 0,
  ban_reason VARCHAR(200) NULL,
  email_verified TINYINT(1) NOT NULL DEFAULT 0,
  email_notify TINYINT(1) NOT NULL DEFAULT 1,
  avatar VARCHAR(120) NULL,
  cover VARCHAR(120) NULL,
  created_at INT UNSIGNED NOT NULL,
  last_seen INT UNSIGNED NULL,
  UNIQUE KEY uq_username (username),
  UNIQUE KEY uq_email (email)
) $t",
"CREATE TABLE IF NOT EXISTS sessions (
  id CHAR(64) PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  created_at INT UNSIGNED NOT NULL,
  expires_at INT UNSIGNED NOT NULL,
  ip VARCHAR(45) NULL,
  ua VARCHAR(200) NULL,
  KEY idx_sess_user (user_id),
  CONSTRAINT fk_sess_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) $t",
"CREATE TABLE IF NOT EXISTS settings (k VARCHAR(60) PRIMARY KEY, v MEDIUMTEXT NULL) $t",
"CREATE TABLE IF NOT EXISTS rate_limits (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  k VARCHAR(120) NOT NULL,
  t INT UNSIGNED NOT NULL,
  KEY idx_rl (k, t)
) $t",
"CREATE TABLE IF NOT EXISTS email_codes (
  user_id INT UNSIGNED NOT NULL,
  purpose VARCHAR(10) NOT NULL,
  code_hash CHAR(64) NOT NULL,
  expires_at INT UNSIGNED NOT NULL,
  attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  created_at INT UNSIGNED NOT NULL,
  PRIMARY KEY (user_id, purpose),
  CONSTRAINT fk_code_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) $t",
"CREATE TABLE IF NOT EXISTS mail_queue (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  to_email VARCHAR(120) NOT NULL,
  subject VARCHAR(255) NOT NULL,
  body MEDIUMTEXT NOT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'queued',
  attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  error VARCHAR(500) NULL,
  next_try_at INT UNSIGNED NOT NULL DEFAULT 0,
  locked_at INT UNSIGNED NULL,
  created_at INT UNSIGNED NOT NULL,
  sent_at INT UNSIGNED NULL,
  KEY idx_mq (status, next_try_at)
) $t",
"CREATE TABLE IF NOT EXISTS categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(90) NOT NULL,
  name VARCHAR(80) NOT NULL,
  description VARCHAR(200) NULL,
  icon VARCHAR(16) NULL,
  sort INT NOT NULL DEFAULT 0,
  mod_only TINYINT(1) NOT NULL DEFAULT 0,
  UNIQUE KEY uq_cat_slug (slug)
) $t",
"CREATE TABLE IF NOT EXISTS threads (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NULL,
  title VARCHAR(150) NOT NULL,
  body MEDIUMTEXT NOT NULL,
  is_pinned TINYINT(1) NOT NULL DEFAULT 0,
  is_locked TINYINT(1) NOT NULL DEFAULT 0,
  is_hidden TINYINT(1) NOT NULL DEFAULT 0,
  is_solved TINYINT(1) NOT NULL DEFAULT 0,
  views INT UNSIGNED NOT NULL DEFAULT 0,
  reply_count INT UNSIGNED NOT NULL DEFAULT 0,
  like_count INT UNSIGNED NOT NULL DEFAULT 0,
  last_reply_at INT UNSIGNED NOT NULL,
  created_at INT UNSIGNED NOT NULL,
  updated_at INT UNSIGNED NULL,
  KEY idx_threads_cat (category_id, is_pinned, last_reply_at),
  KEY idx_threads_user (user_id),
  CONSTRAINT fk_thr_cat FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE,
  CONSTRAINT fk_thr_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) $t",
"CREATE TABLE IF NOT EXISTS replies (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  thread_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NULL,
  body MEDIUMTEXT NOT NULL,
  is_hidden TINYINT(1) NOT NULL DEFAULT 0,
  like_count INT UNSIGNED NOT NULL DEFAULT 0,
  created_at INT UNSIGNED NOT NULL,
  updated_at INT UNSIGNED NULL,
  KEY idx_replies_thread (thread_id, created_at),
  CONSTRAINT fk_rep_thr FOREIGN KEY (thread_id) REFERENCES threads(id) ON DELETE CASCADE,
  CONSTRAINT fk_rep_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) $t",
"CREATE TABLE IF NOT EXISTS likes (
  user_id INT UNSIGNED NOT NULL,
  target_type VARCHAR(12) NOT NULL,
  target_id INT UNSIGNED NOT NULL,
  created_at INT UNSIGNED NOT NULL,
  PRIMARY KEY (user_id, target_type, target_id),
  CONSTRAINT fk_like_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) $t",
"CREATE TABLE IF NOT EXISTS documents (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  title VARCHAR(150) NOT NULL,
  description TEXT NULL,
  subject VARCHAR(60) NOT NULL,
  grade VARCHAR(60) NOT NULL,
  doc_type VARCHAR(60) NOT NULL,
  file_path VARCHAR(255) NULL,
  file_name VARCHAR(160) NULL,
  file_size INT UNSIGNED NULL,
  mime VARCHAR(120) NULL,
  external_url VARCHAR(500) NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'pending',
  reject_reason VARCHAR(200) NULL,
  downloads INT UNSIGNED NOT NULL DEFAULT 0,
  like_count INT UNSIGNED NOT NULL DEFAULT 0,
  reviewed_by INT UNSIGNED NULL,
  created_at INT UNSIGNED NOT NULL,
  reviewed_at INT UNSIGNED NULL,
  KEY idx_docs_status (status, created_at),
  CONSTRAINT fk_doc_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) $t",
"CREATE TABLE IF NOT EXISTS clubs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(90) NOT NULL,
  name VARCHAR(80) NOT NULL,
  icon VARCHAR(16) NULL,
  color VARCHAR(7) NULL,
  category VARCHAR(40) NULL,
  short_desc VARCHAR(200) NULL,
  description TEXT NULL,
  meeting_time VARCHAR(120) NULL,
  contact VARCHAR(200) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  open_join TINYINT(1) NOT NULL DEFAULT 1,
  created_at INT UNSIGNED NOT NULL,
  UNIQUE KEY uq_club_slug (slug)
) $t",
"CREATE TABLE IF NOT EXISTS club_members (
  club_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  role VARCHAR(10) NOT NULL DEFAULT 'member',
  status VARCHAR(10) NOT NULL DEFAULT 'pending',
  note VARCHAR(500) NULL,
  created_at INT UNSIGNED NOT NULL,
  PRIMARY KEY (club_id, user_id),
  KEY idx_cm_user (user_id),
  CONSTRAINT fk_cm_club FOREIGN KEY (club_id) REFERENCES clubs(id) ON DELETE CASCADE,
  CONSTRAINT fk_cm_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) $t",
"CREATE TABLE IF NOT EXISTS club_posts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  club_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NULL,
  title VARCHAR(150) NOT NULL,
  body TEXT NOT NULL,
  created_at INT UNSIGNED NOT NULL,
  KEY idx_cp_club (club_id, created_at),
  CONSTRAINT fk_cp_club FOREIGN KEY (club_id) REFERENCES clubs(id) ON DELETE CASCADE,
  CONSTRAINT fk_cp_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) $t",
"CREATE TABLE IF NOT EXISTS confessions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  number INT UNSIGNED NULL,
  body TEXT NOT NULL,
  tag VARCHAR(30) NULL,
  author_id INT UNSIGNED NULL,
  ip_hash CHAR(32) NULL,
  track_code VARCHAR(12) NOT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'pending',
  reject_reason VARCHAR(200) NULL,
  is_sensitive TINYINT(1) NOT NULL DEFAULT 0,
  flagged_words VARCHAR(255) NULL,
  contact_note VARCHAR(200) NULL,
  like_count INT UNSIGNED NOT NULL DEFAULT 0,
  comment_count INT UNSIGNED NOT NULL DEFAULT 0,
  reviewed_by INT UNSIGNED NULL,
  created_at INT UNSIGNED NOT NULL,
  approved_at INT UNSIGNED NULL,
  UNIQUE KEY uq_conf_num (number),
  UNIQUE KEY uq_conf_code (track_code),
  KEY idx_conf_status (status, approved_at),
  CONSTRAINT fk_conf_user FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE SET NULL
) $t",
"CREATE TABLE IF NOT EXISTS confession_comments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  confession_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NULL,
  body TEXT NOT NULL,
  is_anonymous TINYINT(1) NOT NULL DEFAULT 1,
  is_hidden TINYINT(1) NOT NULL DEFAULT 0,
  created_at INT UNSIGNED NOT NULL,
  KEY idx_cc_conf (confession_id, created_at),
  CONSTRAINT fk_cc_conf FOREIGN KEY (confession_id) REFERENCES confessions(id) ON DELETE CASCADE,
  CONSTRAINT fk_cc_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) $t",
"CREATE TABLE IF NOT EXISTS announcements (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  title VARCHAR(200) NOT NULL,
  body MEDIUMTEXT NOT NULL,
  kind VARCHAR(10) NOT NULL DEFAULT 'news',
  event_date DATE NULL,
  is_pinned TINYINT(1) NOT NULL DEFAULT 0,
  created_at INT UNSIGNED NOT NULL,
  updated_at INT UNSIGNED NULL,
  CONSTRAINT fk_ann_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) $t",
"CREATE TABLE IF NOT EXISTS reports (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  reporter_id INT UNSIGNED NULL,
  target_type VARCHAR(12) NOT NULL,
  target_id INT UNSIGNED NOT NULL,
  reason VARCHAR(1200) NOT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'open',
  resolved_by INT UNSIGNED NULL,
  created_at INT UNSIGNED NOT NULL,
  resolved_at INT UNSIGNED NULL,
  KEY idx_rep_status (status, created_at),
  CONSTRAINT fk_rep_reporter FOREIGN KEY (reporter_id) REFERENCES users(id) ON DELETE SET NULL
) $t",
"CREATE TABLE IF NOT EXISTS notifications (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  text VARCHAR(500) NOT NULL,
  link VARCHAR(300) NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at INT UNSIGNED NOT NULL,
  KEY idx_notif_user (user_id, is_read, created_at),
  CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) $t",
"CREATE TABLE IF NOT EXISTS posts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  body TEXT NOT NULL,
  images TEXT NULL,
  video VARCHAR(120) NULL,
  bg VARCHAR(16) NULL,
  like_count INT UNSIGNED NOT NULL DEFAULT 0,
  comment_count INT UNSIGNED NOT NULL DEFAULT 0,
  is_hidden TINYINT(1) NOT NULL DEFAULT 0,
  created_at INT UNSIGNED NOT NULL,
  updated_at INT UNSIGNED NULL,
  KEY idx_posts_time (is_hidden, id),
  KEY idx_posts_user (user_id, id),
  CONSTRAINT fk_post_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) $t",
"CREATE TABLE IF NOT EXISTS post_comments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  post_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NULL,
  body TEXT NOT NULL,
  media VARCHAR(120) NULL,
  media_type VARCHAR(8) NULL,
  is_hidden TINYINT(1) NOT NULL DEFAULT 0,
  created_at INT UNSIGNED NOT NULL,
  KEY idx_pc_post (post_id, id),
  CONSTRAINT fk_pc_post FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
  CONSTRAINT fk_pc_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) $t",
"CREATE TABLE IF NOT EXISTS reactions (
  user_id INT UNSIGNED NOT NULL,
  post_id INT UNSIGNED NOT NULL,
  kind VARCHAR(10) NOT NULL,
  created_at INT UNSIGNED NOT NULL,
  PRIMARY KEY (user_id, post_id),
  KEY idx_react_post (post_id, kind),
  CONSTRAINT fk_react_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_react_post FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE
) $t",
"CREATE TABLE IF NOT EXISTS poll_options (
  post_id INT UNSIGNED NOT NULL,
  idx TINYINT UNSIGNED NOT NULL,
  text VARCHAR(120) NOT NULL,
  votes INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (post_id, idx),
  CONSTRAINT fk_po_post FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE
) $t",
"CREATE TABLE IF NOT EXISTS poll_votes (
  post_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  idx TINYINT UNSIGNED NOT NULL,
  created_at INT UNSIGNED NOT NULL,
  PRIMARY KEY (post_id, user_id),
  CONSTRAINT fk_pv_post FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
  CONSTRAINT fk_pv_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) $t",
"CREATE TABLE IF NOT EXISTS post_tags (
  post_id INT UNSIGNED NOT NULL,
  tag VARCHAR(50) NOT NULL,
  created_at INT UNSIGNED NOT NULL,
  PRIMARY KEY (post_id, tag),
  KEY idx_tag_time (tag, created_at),
  KEY idx_tag_recent (created_at),
  CONSTRAINT fk_pt_post FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE
) $t",
"CREATE TABLE IF NOT EXISTS audit_log (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  action VARCHAR(60) NOT NULL,
  detail VARCHAR(500) NULL,
  ip VARCHAR(45) NULL,
  created_at INT UNSIGNED NOT NULL,
  KEY idx_audit_time (created_at)
) $t",
    ];
}

function install_schema(PDO $pdo): void {
    foreach (schema_sql() as $sql) $pdo->exec($sql);
    $ins = $pdo->prepare('INSERT IGNORE INTO settings(k, v) VALUES (?, ?)');
    foreach (DEFAULT_SETTINGS as $k => $v) $ins->execute([$k, $v]);
    $ins->execute(['schema_version', (string)SCHEMA_VERSION]);
    $now = time();

    if (!$pdo->query('SELECT 1 FROM categories LIMIT 1')->fetch()) {
        $cats = [
            ['thong-bao-chung', 'Thông báo chung', 'Thông báo từ Ban quản trị cộng đồng', '📢', 1],
            ['hoi-dap-hoc-tap', 'Hỏi đáp học tập', 'Hỏi bài, giải bài tập, trao đổi kiến thức các môn', '📚', 0],
            ['on-thi-tot-nghiep', 'Ôn thi tốt nghiệp THPT & Đại học', 'Kinh nghiệm ôn thi, chọn tổ hợp, thi ĐGNL/ĐGTD', '🎯', 0],
            ['huong-nghiep', 'Hướng nghiệp & Tuyển sinh', 'Chọn ngành, chọn trường, học bổng, du học', '🧭', 0],
            ['doi-song-hoc-duong', 'Đời sống học đường', 'Chuyện trường lớp, phong trào, hoạt động ngoại khoá', '🏫', 0],
            ['cuu-hoc-sinh', 'Góc cựu học sinh', 'Hội khoá, kỷ niệm, chia sẻ kinh nghiệm từ các anh chị đi trước', '🎓', 0],
            ['gop-y', 'Góp ý', 'Góp ý cho Ban quản trị và cho website', '💬', 0],
        ];
        $st = $pdo->prepare('INSERT INTO categories(slug, name, description, icon, mod_only, sort) VALUES (?,?,?,?,?,?)');
        foreach ($cats as $i => $c) $st->execute([$c[0], $c[1], $c[2], $c[3], $c[4], $i]);
    }
    if (!$pdo->query('SELECT 1 FROM clubs LIMIT 1')->fetch()) {
        $clubs = [
            ['clb-tieng-anh', 'CLB Tiếng Anh', '🗣️', '#2563eb', 'Học thuật', 'Giao tiếp, thuyết trình, luyện IELTS và thi HSG tiếng Anh.'],
            ['clb-stem-tin-hoc', 'CLB STEM & Tin học', '🤖', '#7c3aed', 'Học thuật', 'Lập trình, robot, nghiên cứu khoa học kỹ thuật.'],
            ['clb-van-hoc-doc-sach', 'CLB Văn học & Đọc sách', '📖', '#b45309', 'Học thuật', 'Đọc sách, viết sáng tạo, tủ sách lớp học.'],
            ['clb-the-thao', 'CLB Thể thao', '⚽', '#16a34a', 'Thể thao', 'Bóng đá, bóng chuyền, cầu lông và các giải đấu trong trường.'],
            ['clb-van-nghe', 'CLB Văn nghệ', '🎤', '#db2777', 'Nghệ thuật', 'Ca hát, nhảy, nhạc cụ, biểu diễn trong các dịp lễ.'],
            ['clb-tinh-nguyen', 'CLB Tình nguyện', '🤝', '#dc2626', 'Xã hội', 'Hoạt động thiện nguyện, bảo vệ môi trường, giúp đỡ bạn khó khăn.'],
            ['clb-truyen-thong', 'CLB Truyền thông', '📸', '#0891b2', 'Nghệ thuật', 'Chụp ảnh, quay dựng video, viết bài cho trang cộng đồng.'],
        ];
        $st = $pdo->prepare('INSERT INTO clubs(slug, name, icon, color, category, short_desc, description, meeting_time, contact, created_at) VALUES (?,?,?,?,?,?,?,?,?,?)');
        foreach ($clubs as $c) $st->execute([$c[0], $c[1], $c[2], $c[3], $c[4], $c[5],
            $c[5] . "\n\nBan quản trị có thể cập nhật mô tả chi tiết, lịch sinh hoạt và người phụ trách của câu lạc bộ trong mục Quản trị.", 'Cập nhật sau', '', $now]);
    }
    if (!$pdo->query('SELECT 1 FROM announcements LIMIT 1')->fetch()) {
        $pdo->prepare('INSERT INTO announcements(title, body, kind, is_pinned, created_at) VALUES (?,?,?,?,?)')->execute([
            'Chào mừng đến với TDT Hub – cộng đồng học sinh THPT Tống Duy Tân!',
            "Đây là trang cộng đồng do học sinh tự lập và vận hành – không phải kênh thông tin chính thức của nhà trường. Bài viết, thông báo và tài liệu ở đây do các thành viên chia sẻ cho nhau.\n\n• Diễn đàn: hỏi bài, trao đổi kinh nghiệm ôn thi, hướng nghiệp.\n• Tài liệu ôn thi: chia sẻ đề thi, chuyên đề theo từng môn – tất cả đều được kiểm duyệt.\n• Câu lạc bộ: tìm hiểu và đăng ký tham gia các CLB của trường.\n• Cựu học sinh: kết nối các khoá, tìm anh chị tư vấn ngành nghề.\n• Confession: tâm sự ẩn danh, được duyệt trước khi đăng.\n\nTrước khi tham gia, các bạn vui lòng đọc kỹ Nội quy cộng đồng nhé!",
            'news', 1, $now]);
    }
}

/** Nâng cấp CSDL đã cài từ phiên bản cũ (chạy tự động một lần) */
function migrate_schema(): void {
    $pdo = db();
    $cur = (int)setting('schema_version');
    $cols = fn(string $t) => $pdo->query("SHOW COLUMNS FROM `$t`")->fetchAll(PDO::FETCH_COLUMN);
    if ($cur < 2 && !in_array('avatar', $cols('users'), true)) $pdo->exec('ALTER TABLE users ADD avatar VARCHAR(120) NULL, ADD cover VARCHAR(120) NULL');
    foreach (schema_sql() as $sql) $pdo->exec($sql); // tạo các bảng còn thiếu
    if ($cur < 3) {
        if (!in_array('video', $cols('posts'), true)) $pdo->exec('ALTER TABLE posts ADD video VARCHAR(120) NULL AFTER images, ADD bg VARCHAR(16) NULL AFTER video');
        if (!in_array('media', $cols('post_comments'), true)) $pdo->exec('ALTER TABLE post_comments ADD media VARCHAR(120) NULL AFTER body, ADD media_type VARCHAR(8) NULL AFTER media');
        // Chuyển lượt "thích" cũ của bài viết thành cảm xúc love
        $pdo->exec("INSERT IGNORE INTO reactions(user_id, post_id, kind, created_at) SELECT l.user_id, l.target_id, 'love', l.created_at FROM likes l JOIN posts p ON p.id = l.target_id WHERE l.target_type = 'post'");
        $pdo->exec('UPDATE posts p SET like_count = (SELECT COUNT(*) FROM reactions r WHERE r.post_id = p.id)');
    }
    if ($cur < 4) {
        // Trang do học sinh lập: bỏ các mô tả mặc định nghe như kênh chính thức của nhà trường (chỉ sửa nếu chưa bị Ban quản trị chỉnh tay)
        $up = $pdo->prepare('UPDATE categories SET description = ? WHERE description = ?');
        $up->execute(['Thông báo từ Ban quản trị cộng đồng', 'Thông báo từ Ban quản trị và nhà trường']);
        $up->execute(['Góp ý cho Ban quản trị và cho website', 'Góp ý cho nhà trường và cho website']);
        $pdo->prepare('UPDATE clubs SET short_desc = REPLACE(short_desc, ?, ?), description = REPLACE(description, ?, ?)')->execute(['viết bài cho fanpage của trường.', 'viết bài cho trang cộng đồng.', 'viết bài cho fanpage của trường.', 'viết bài cho trang cộng đồng.']);
        $pdo->prepare('UPDATE announcements SET title = ?, body = REPLACE(body, ?, ?) WHERE title = ?')->execute(['Chào mừng đến với TDT Hub – cộng đồng học sinh THPT Tống Duy Tân!', 'Đây là không gian chung của học sinh, cựu học sinh, thầy cô và phụ huynh nhà trường.', 'Đây là trang cộng đồng do học sinh tự lập và vận hành – không phải kênh thông tin chính thức của nhà trường. Bài viết, thông báo và tài liệu ở đây do các thành viên chia sẻ cho nhau.', 'Chào mừng đến với Cổng cộng đồng THPT Tống Duy Tân!']);
    }
    if ($cur < 5) {
        // Bộ đề chính thức / minh họa của Bộ GD&ĐT cho mục Tài liệu (Toán, Ngữ văn, Tiếng Anh)
        require_once __DIR__ . '/seed_docs.php';
        seed_exam_docs($pdo);
    }
    set_setting('schema_version', (string)SCHEMA_VERSION);
}
