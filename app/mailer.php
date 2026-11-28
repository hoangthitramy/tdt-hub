<?php
/**
 * Gửi email qua SMTP (Gmail) – tự viết, không cần thư viện ngoài.
 * InfinityFree tắt hàm mail() nên bắt buộc gửi qua SMTP với Mật khẩu ứng dụng Gmail.
 */
declare(strict_types=1);

function mail_enabled(): bool {
    return setting('mail_enabled') === '1' && setting('mail_user') !== '' && setting('mail_pass') !== '';
}
function email_verification_on(): bool { return mail_enabled() && setting('require_email_verify') === '1'; }

/** Mẫu email HTML có logo trường */
function mail_template(string $heading, array $paragraphs, ?string $buttonUrl = null, string $buttonText = 'Mở trang web', ?string $code = null): string {
    $site = site_url();
    $logo = $site . '/public/img/logo.png';
    $paras = implode('', array_map(fn($p) => '<p style="margin:0 0 12px;font-size:15px;line-height:1.6;color:#1f2937">' . nl2br(e($p)) . '</p>', $paragraphs));
    $codeHtml = $code ? '<div style="margin:18px 0;text-align:center"><span style="display:inline-block;font-size:30px;letter-spacing:8px;font-weight:700;background:#eef3ff;color:#0b3d91;padding:12px 22px;border-radius:10px;border:2px dashed #0b3d91">' . e($code) . '</span></div>' : '';
    $btn = $buttonUrl ? '<p style="text-align:center;margin:22px 0 8px"><a href="' . e($buttonUrl) . '" style="background:#0b3d91;color:#fff;text-decoration:none;padding:11px 22px;border-radius:8px;font-weight:600;display:inline-block">' . e($buttonText) . '</a></p>' : '';
    return '<!doctype html><html><body style="margin:0;background:#f5f7fb;font-family:Arial,Helvetica,sans-serif">'
        . '<table width="100%" cellpadding="0" cellspacing="0" style="background:#f5f7fb;padding:24px 0"><tr><td align="center">'
        . '<table width="560" cellpadding="0" cellspacing="0" style="max-width:560px;width:100%;background:#fff;border-radius:12px;overflow:hidden;border:1px solid #e5e7eb">'
        . '<tr><td style="background:#0b3d91;padding:18px 24px"><img src="' . e($logo) . '" alt="" width="44" height="38" style="vertical-align:middle;background:#fff;border-radius:8px;padding:2px"> '
        . '<span style="color:#fff;font-size:17px;font-weight:700;vertical-align:middle;margin-left:8px">' . e(setting('site_name')) . '</span></td></tr>'
        . '<tr><td style="padding:24px"><h2 style="margin:0 0 14px;color:#0b3d91;font-size:20px">' . e($heading) . '</h2>' . $paras . $codeHtml . $btn . '</td></tr>'
        . '<tr><td style="padding:14px 24px;background:#f9fafb;color:#6b7280;font-size:12px;line-height:1.5">' . e(setting('school_name')) . ' · ' . e(setting('address'))
        . '<br>Email tự động từ <a href="' . e($site) . '" style="color:#0b3d91">' . e(parse_url($site, PHP_URL_HOST) ?: $site) . '</a>. Bạn có thể tắt email thông báo trong Cài đặt tài khoản.</td></tr>'
        . '</table></td></tr></table></body></html>';
}

/** Gửi ngay. Trả về null nếu thành công, hoặc chuỗi mô tả lỗi. */
function smtp_send(string $to, string $subject, string $html, ?array $override = null): ?string {
    $o = $override ?? [
        'host' => setting('mail_host') ?: 'smtp.gmail.com',
        'port' => (int)(setting('mail_port') ?: 465),
        'secure' => setting('mail_secure') ?: 'ssl',
        'user' => setting('mail_user'),
        'pass' => decrypt_secret(setting('mail_pass')),
        'from_name' => setting('mail_from_name') ?: setting('site_name'),
    ];
    if (!$o['user'] || !$o['pass']) return 'Chưa cấu hình tài khoản Gmail gửi thư.';
    if (!valid_email($to)) return 'Địa chỉ người nhận không hợp lệ.';
    $host = $o['host'];
    $remote = ($o['secure'] === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $o['port'];
    $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'peer_name' => $host, 'SNI_enabled' => true]]);
    $errno = 0; $errstr = '';
    $fp = @stream_socket_client($remote, $errno, $errstr, 20, STREAM_CLIENT_CONNECT, $ctx);
    if (!$fp) return "Không kết nối được máy chủ SMTP $host:{$o['port']} ($errstr).";
    stream_set_timeout($fp, 25);
    $read = function () use ($fp): array {
        $data = '';
        while (($line = fgets($fp, 1024)) !== false) {
            $data .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') break;
        }
        return [(int)substr($data, 0, 3), trim($data)];
    };
    $cmd = function (string $c, array $expect) use ($fp, $read): ?string {
        fwrite($fp, $c . "\r\n");
        [$code, $msg] = $read();
        if (!in_array($code, $expect, true)) return $msg ?: 'Không có phản hồi';
        return null;
    };
    try {
        [$code, $msg] = $read();
        if ($code !== 220) return 'Máy chủ SMTP từ chối: ' . $msg;
        $ehloHost = preg_replace('/[^a-z0-9.-]/i', '', (string)($_SERVER['HTTP_HOST'] ?? 'localhost')) ?: 'localhost';
        if ($err = $cmd('EHLO ' . $ehloHost, [250])) return 'EHLO lỗi: ' . $err;
        if ($o['secure'] === 'tls') {
            if ($err = $cmd('STARTTLS', [220])) return 'STARTTLS lỗi: ' . $err;
            if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) return 'Không bật được mã hoá TLS.';
            if ($err = $cmd('EHLO ' . $ehloHost, [250])) return 'EHLO lỗi: ' . $err;
        }
        if ($err = $cmd('AUTH LOGIN', [334])) return 'AUTH lỗi: ' . $err;
        if ($err = $cmd(base64_encode($o['user']), [334])) return 'Tên đăng nhập SMTP bị từ chối: ' . $err;
        if ($err = $cmd(base64_encode($o['pass']), [235])) {
            return 'Gmail từ chối đăng nhập. Hãy kiểm tra lại địa chỉ Gmail và Mật khẩu ứng dụng (16 ký tự). Chi tiết: ' . $err;
        }
        if ($err = $cmd('MAIL FROM:<' . $o['user'] . '>', [250])) return 'MAIL FROM lỗi: ' . $err;
        if ($err = $cmd('RCPT TO:<' . $to . '>', [250, 251])) return 'Người nhận bị từ chối: ' . $err;
        if ($err = $cmd('DATA', [354])) return 'DATA lỗi: ' . $err;

        $enc = fn(string $s) => '=?UTF-8?B?' . base64_encode($s) . '?=';
        $boundary = 'b' . bin2hex(random_bytes(12));
        $domain = substr(strrchr($o['user'], '@') ?: '@localhost', 1);
        $text = trim(html_entity_decode(strip_tags(preg_replace(['/<br\s*\/?>/i', '/<\/p>/i', '/<\/h2>/i'], "\n", $html)), ENT_QUOTES, 'UTF-8'));
        $text = preg_replace("/\n\s*\n+/", "\n\n", $text);
        $headers = [
            'Date: ' . date(DATE_RFC2822),
            'From: ' . $enc($o['from_name']) . ' <' . $o['user'] . '>',
            'To: <' . $to . '>',
            'Subject: ' . $enc($subject),
            'Message-ID: <' . bin2hex(random_bytes(10)) . '@' . $domain . '>',
            'MIME-Version: 1.0',
            'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
        ];
        $body = implode("\r\n", $headers) . "\r\n\r\n"
            . "--$boundary\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($text), 76, "\r\n")
            . "--$boundary\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($html), 76, "\r\n")
            . "--$boundary--\r\n";
        fwrite($fp, $body . ".\r\n");
        [$code, $msg] = $read();
        if ($code !== 250) return 'Gửi thư thất bại: ' . $msg;
        fwrite($fp, "QUIT\r\n");
        return null;
    } finally {
        @fclose($fp);
    }
}

/** Đưa vào hàng đợi – được gửi dần sau khi trang đã trả về cho người dùng (InfinityFree không có cron). */
function queue_mail(string $to, string $subject, string $html): void {
    run('INSERT INTO mail_queue(to_email, subject, body, status, attempts, created_at) VALUES (?,?,?,?,0,?)', [$to, $subject, $html, 'queued', time()]);
}

function process_mail_queue(int $max = 4): void {
    if (!is_installed() || !mail_enabled()) return;
    try {
        $deadline = microtime(true) + 20;
        for ($i = 0; $i < $max && microtime(true) < $deadline; $i++) {
            $m = row("SELECT * FROM mail_queue WHERE status = 'queued' AND next_try_at <= ? ORDER BY id LIMIT 1", [time()]);
            if (!$m) return;
            // Khoá bản ghi để hai yêu cầu song song không gửi trùng
            if (!run("UPDATE mail_queue SET status = 'sending', locked_at = ? WHERE id = ? AND status = 'queued'", [time(), $m['id']])) continue;
            $err = smtp_send($m['to_email'], $m['subject'], $m['body']);
            if ($err === null) run("UPDATE mail_queue SET status = 'sent', sent_at = ?, error = NULL WHERE id = ?", [time(), $m['id']]);
            else {
                $att = (int)$m['attempts'] + 1;
                run('UPDATE mail_queue SET status = ?, attempts = ?, error = ?, next_try_at = ? WHERE id = ?',
                    [$att >= 4 ? 'failed' : 'queued', $att, mb_substr($err, 0, 500), time() + 300 * $att, $m['id']]);
                if (str_contains($err, 'kết nối') || str_contains($err, 'từ chối đăng nhập')) return; // lỗi cấu hình: dừng lượt này
            }
        }
        // Dọn thư cũ đã gửi
        if (random_int(1, 30) === 1) run("DELETE FROM mail_queue WHERE status = 'sent' AND sent_at < ?", [time() - 86400 * 14]);
        // Thư kẹt ở trạng thái 'sending' (do tiến trình bị ngắt) quá 10 phút -> thử lại
        run("UPDATE mail_queue SET status = 'queued' WHERE status = 'sending' AND locked_at < ? AND attempts < 4", [time() - 600]);
    } catch (Throwable $e) {
        error_log('[mail] ' . $e->getMessage());
    }
}

// ---------------------------------------------------------------- Mã xác minh
/** Tạo mã 6 số, lưu dạng băm. purpose: verify | reset */
function create_code(int $userId, string $purpose): string {
    $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    run('DELETE FROM email_codes WHERE user_id = ? AND purpose = ?', [$userId, $purpose]);
    run('INSERT INTO email_codes(user_id, purpose, code_hash, expires_at, attempts, created_at) VALUES (?,?,?,?,0,?)',
        [$userId, $purpose, hash_hmac('sha256', $code, secret()), time() + 15 * 60, time()]);
    return $code;
}
/** Kiểm tra mã. Trả về null nếu đúng, chuỗi lỗi nếu sai. Mã đúng sẽ bị xoá (dùng 1 lần). */
function check_code(int $userId, string $purpose, string $code): ?string {
    $r = row('SELECT * FROM email_codes WHERE user_id = ? AND purpose = ?', [$userId, $purpose]);
    if (!$r) return 'Mã không hợp lệ hoặc đã hết hạn. Vui lòng yêu cầu mã mới.';
    if ((int)$r['expires_at'] < time()) return 'Mã đã hết hạn (hiệu lực 15 phút). Vui lòng yêu cầu mã mới.';
    if ((int)$r['attempts'] >= 5) return 'Bạn đã nhập sai quá nhiều lần. Vui lòng yêu cầu mã mới.';
    $code = preg_replace('/\D/', '', $code);
    if (!hash_equals($r['code_hash'], hash_hmac('sha256', $code, secret()))) {
        run('UPDATE email_codes SET attempts = attempts + 1 WHERE user_id = ? AND purpose = ?', [$userId, $purpose]);
        return 'Mã xác minh không đúng.';
    }
    run('DELETE FROM email_codes WHERE user_id = ? AND purpose = ?', [$userId, $purpose]);
    return null;
}

function send_verify_code(array $u): ?string {
    $code = create_code((int)$u['id'], 'verify');
    return smtp_send($u['email'], "Mã xác minh tài khoản: $code", mail_template('Xác minh địa chỉ email', [
        'Chào ' . $u['display_name'] . ',',
        'Cảm ơn bạn đã tham gia ' . setting('site_name') . '. Mã xác minh email của bạn là:',
    ], site_url() . '/xac-minh-email', 'Nhập mã xác minh', $code)
        );
}
function send_reset_code(array $u): ?string {
    $code = create_code((int)$u['id'], 'reset');
    return smtp_send($u['email'], "Mã đặt lại mật khẩu: $code", mail_template('Đặt lại mật khẩu', [
        'Chào ' . $u['display_name'] . ',',
        'Có yêu cầu đặt lại mật khẩu cho tài khoản @' . $u['username'] . '. Mã của bạn (hiệu lực 15 phút):',
        'Nếu bạn không yêu cầu, hãy bỏ qua email này – mật khẩu của bạn vẫn an toàn.',
    ], site_url() . '/dat-lai-mat-khau?email=' . rawurlencode($u['email']), 'Đặt lại mật khẩu', $code));
}
