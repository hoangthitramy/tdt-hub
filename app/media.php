<?php
/**
 * Lưu ảnh người dùng tải lên: kiểm tra đúng là ảnh, xoay đúng chiều, thu nhỏ và nén lại thành JPEG.
 * Việc nén lại bằng GD loại bỏ mọi dữ liệu lạ giấu trong tệp ảnh và giúp trang tải nhanh.
 * Ảnh được lưu trong thư mục /media (Apache phục vụ trực tiếp, không chạy PHP ở đó).
 */
declare(strict_types=1);

const IMAGE_MAX_INPUT_MB = 8;

/**
 * @param array  $file  một phần tử của $_FILES
 * @param string $kind  post | avatar | cover
 * @return array [đường dẫn tương đối "media/..." | null, lỗi | null]
 */
function save_image(array $file, string $kind): array {
    $err = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($err === UPLOAD_ERR_NO_FILE) return [null, null];
    if (in_array($err, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) return [null, 'Ảnh quá lớn (tối đa ' . IMAGE_MAX_INPUT_MB . ' MB).'];
    if ($err !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) return [null, 'Tải ảnh thất bại, vui lòng thử lại.'];
    if ($file['size'] > IMAGE_MAX_INPUT_MB * 1048576) return [null, 'Ảnh quá lớn (tối đa ' . IMAGE_MAX_INPUT_MB . ' MB).'];
    $info = @getimagesize($file['tmp_name']);
    if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP], true)) return [null, 'Chỉ nhận ảnh JPG, PNG, GIF hoặc WEBP.'];
    [$w, $h] = $info;
    if ($w < 10 || $h < 10 || $w * $h > 30000000) return [null, 'Kích thước ảnh không hợp lệ (quá nhỏ hoặc quá lớn).'];
    if (!function_exists('imagecreatefromstring')) return [null, 'Máy chủ chưa hỗ trợ xử lý ảnh (thiếu GD).'];

    @ini_set('memory_limit', '256M');
    $src = @imagecreatefromstring((string)file_get_contents($file['tmp_name']));
    if (!$src) return [null, 'Không đọc được ảnh, tệp có thể bị hỏng.'];

    // Xoay theo EXIF (ảnh chụp từ điện thoại)
    if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
        $exif = @exif_read_data($file['tmp_name']);
        $o = (int)($exif['Orientation'] ?? 1);
        $rot = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0;
        if ($rot) { $r = imagerotate($src, $rot, 0); if ($r) { $src = $r; } }
    }
    $w = imagesx($src); $h = imagesy($src);

    // Kích thước đích
    $sx = 0; $sy = 0; $sw = $w; $sh = $h;
    if ($kind === 'avatar') {                     // cắt vuông ở giữa, 320x320
        $side = min($w, $h); $sx = (int)(($w - $side) / 2); $sy = (int)(($h - $side) / 2); $sw = $sh = $side;
        $dw = $dh = min(320, $side);
    } elseif ($kind === 'cover') {                // tỉ lệ 3:1, rộng tối đa 1500
        $target = 3.0;
        if ($w / $h > $target) { $sw = (int)($h * $target); $sx = (int)(($w - $sw) / 2); }
        else { $sh = (int)($w / $target); $sy = (int)(($h - $sh) / 2); }
        $dw = min(1500, $sw); $dh = (int)round($dw / $target);
    } else {                                      // ảnh bài viết: cạnh dài tối đa 1600
        $scale = min(1, 1600 / max($w, $h));
        $dw = max(1, (int)round($w * $scale)); $dh = max(1, (int)round($h * $scale));
    }
    $dst = imagecreatetruecolor($dw, $dh);
    imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255)); // nền trắng cho ảnh PNG trong suốt
    imagecopyresampled($dst, $src, 0, 0, $sx, $sy, $dw, $dh, $sw, $sh);

    $rel = 'media/' . date('Y') . '/' . date('m') . '/' . $kind . '-' . token(10) . '.jpg';
    $abs = ROOT . '/' . $rel;
    if (!is_dir(dirname($abs))) @mkdir(dirname($abs), 0755, true);
    imageinterlace($dst, true);
    $ok = imagejpeg($dst, $abs, $kind === 'avatar' ? 86 : 80);
    if (!$ok) return [null, 'Không lưu được ảnh trên máy chủ.'];
    return [$rel, null];
}

/** Gom các ảnh trong trường input nhiều tệp (name="images[]") thành danh sách $_FILES đơn */
function uploaded_list(string $field): array {
    $f = $_FILES[$field] ?? null;
    if (!$f || !is_array($f['name'] ?? null)) return [];
    $out = [];
    foreach ($f['name'] as $i => $name) {
        if (($f['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
        $out[] = ['name' => $name, 'type' => $f['type'][$i], 'tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]];
    }
    return $out;
}

/** Lưu video ngắn (MP4/WEBM/MOV), kiểm tra chữ ký tệp thật sự là video. Máy chủ miễn phí không chuyển mã được nên giữ nguyên tệp. */
function save_video(array $file): array {
    $err = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    $max = max_upload_mb();
    if ($err === UPLOAD_ERR_NO_FILE) return [null, null];
    if (in_array($err, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) return [null, "Video quá lớn (tối đa $max MB). Video dài hãy đăng lên YouTube rồi dán liên kết."];
    if ($err !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) return [null, 'Tải video thất bại, vui lòng thử lại.'];
    if ($file['size'] > $max * 1048576) return [null, "Video quá lớn (tối đa $max MB). Video dài hãy đăng lên YouTube rồi dán liên kết."];
    $head = (string)file_get_contents($file['tmp_name'], false, null, 0, 16);
    if (substr($head, 4, 4) === 'ftyp') $ext = 'mp4';                 // MP4 / MOV (iPhone)
    elseif (str_starts_with($head, "\x1A\x45\xDF\xA3")) $ext = 'webm';
    else return [null, 'Chỉ nhận video MP4, MOV hoặc WEBM.'];
    $rel = 'media/' . date('Y') . '/' . date('m') . '/video-' . token(10) . '.' . $ext;
    $abs = ROOT . '/' . $rel;
    if (!is_dir(dirname($abs))) @mkdir(dirname($abs), 0755, true);
    if (!move_uploaded_file($file['tmp_name'], $abs)) return [null, 'Không lưu được video trên máy chủ.'];
    return [$rel, null];
}
/** Tệp là ảnh hay video (dựa vào chữ ký tệp, không tin phần mở rộng) */
function media_kind(array $file): ?string {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if (($file['error'] ?? 0) !== UPLOAD_ERR_OK) return 'image'; // để save_image báo lỗi phù hợp
    if (@getimagesize($file['tmp_name'])) return 'image';
    $head = (string)@file_get_contents($file['tmp_name'], false, null, 0, 16);
    return (substr($head, 4, 4) === 'ftyp' || str_starts_with($head, "\x1A\x45\xDF\xA3")) ? 'video' : 'image';
}
function is_media_path(?string $rel): bool { return (bool)($rel && preg_match('#^media/\d{4}/\d{2}/[\w-]+\.(jpg|mp4|webm)$#', $rel)); }

function delete_media(?string $rel): void {
    if (!is_media_path($rel)) return;
    @unlink(ROOT . '/' . $rel);
}
