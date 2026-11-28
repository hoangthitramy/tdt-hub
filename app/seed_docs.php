<?php
/**
 * Bộ đề thi tốt nghiệp THPT / THPT quốc gia chính thức và đề minh họa, tham khảo của Bộ GD&ĐT (Toán, Ngữ văn, Tiếng Anh).
 * Mỗi mục là liên kết tới bài báo VnExpress đăng đề gốc hoặc tệp PDF đề tham khảo Bộ phát hành (đã kiểm tra mở được, đúng năm, đúng môn ngày 28/11/2026).
 * Không lưu lại tệp của bên khác trên máy chủ: chỉ dẫn link tới nguồn.
 * Định dạng: [môn, năm, loại ('chinh-thuc' | 'tham-khao'), tiêu đề phụ, link]
 */
const SEED_DOCS = [
    // ------------------------------------------------------------- TOÁN
    ['Toán', 2026, 'chinh-thuc', '24 mã đề', 'https://vnexpress.net/de-toan-thi-tot-nghiep-thpt-2026-voi-24-ma-de-chi-tiet-5083951.html'],
    ['Toán', 2025, 'chinh-thuc', '24 mã đề', 'https://vnexpress.net/24-ma-de-thi-toan-tot-nghiep-thpt-2025-4906252.html'],
    ['Toán', 2024, 'chinh-thuc', '24 mã đề', 'https://vnexpress.net/de-toan-thi-tot-nghiep-thpt-nam-2024-4762817.html'],
    ['Toán', 2023, 'chinh-thuc', '24 mã đề', 'https://vnexpress.net/de-toan-thi-tot-nghiep-thpt-nam-2023-4621561.html'],
    ['Toán', 2022, 'chinh-thuc', '24 mã đề, kèm gợi ý đáp án', 'https://vnexpress.net/de-va-goi-y-dap-an-24-ma-de-mon-toan-thpt-4484934.html'],
    ['Toán', 2021, 'chinh-thuc', 'đợt 1', 'https://vnexpress.net/de-toan-thi-tot-nghiep-thpt-nam-2021-4305833.html'],
    ['Toán', 2020, 'chinh-thuc', 'kèm đáp án', 'https://vnexpress.net/de-va-dap-an-toan-thi-tot-nghiep-thpt-4143707.html'],
    ['Toán', 2019, 'chinh-thuc', 'kèm đáp án', 'https://vnexpress.net/de-va-dap-an-mon-toan-thi-thpt-quoc-gia-3943433.html'],
    ['Toán', 2018, 'chinh-thuc', '', 'https://vnexpress.net/de-toan-thi-thpt-quoc-gia-2018-3768175.html'],
    ['Toán', 2017, 'chinh-thuc', '24 mã đề (PDF từng mã)', 'https://vnexpress.net/ma-de-mon-toan-thpt-quoc-gia-3604260.html'],
    ['Toán', 2025, 'tham-khao', 'Đề tham khảo (công bố 18/10/2024, PDF)', 'https://attachment.vnecdn.net/2024/10/18/01-Toan-pdf.pdf'],
    ['Toán', 2025, 'tham-khao', 'Đề minh họa cấu trúc mới (công bố 29/12/2023, PDF)', 'https://attachment.vnecdn.net/2023/12/29/2-Toan-pdf.pdf'],
    ['Toán', 2024, 'tham-khao', 'Đề tham khảo (PDF)', 'https://attachment.vnecdn.net/2024/03/22/1-Toan-De-tham-khao-2024-pdf.pdf'],
    ['Toán', 2023, 'tham-khao', 'Đề tham khảo (PDF)', 'https://attachment.vnecdn.net/2023/03/01/1-Toan-De-tham-khao-K23-pdf_1677640495%5B1700000544%5D.pdf'],
    ['Toán', 2022, 'tham-khao', 'Đề tham khảo (PDF)', 'https://attachment.vnecdn.net/2022/03/31/1-Toan-pdf.pdf'],
    ['Toán', 2021, 'tham-khao', 'Đề tham khảo (PDF)', 'https://attachment.vnecdn.net/2021/03/31/1-Toan-pdf.pdf'],
    ['Toán', 2020, 'tham-khao', 'Đề tham khảo lần 2 (công bố 7/5/2020, PDF)', 'https://attachment.vnecdn.net/2020/05/07/2-De-thi-tham-khao-TN-THPT-2020-Toan-hoc-1-pdf.pdf'],
    ['Toán', 2020, 'tham-khao', 'Đề minh họa lần 1 (công bố 3/4/2020, PDF)', 'https://attachment.vnecdn.net/2020/04/03/1-De-Toan-Thamkhao-K20-pdf.pdf'],
    ['Toán', 2019, 'tham-khao', 'Đề tham khảo', 'https://vnexpress.net/photo/thpt/de-toan-tham-khao-trong-ky-thi-thpt-quoc-gia-2019-3850175.html'],
    ['Toán', 2017, 'tham-khao', 'Đề tham khảo (công bố 14/5/2017)', 'https://vnexpress.net/photo/tuyen-sinh/de-tham-khao-mon-toan-ky-thi-thpt-quoc-gia-3584566.html'],
    ['Toán', 2017, 'tham-khao', 'Đề minh họa (công bố 5/10/2016)', 'https://vnexpress.net/de-minh-hoa-mon-toan-ky-thi-thpt-quoc-gia-2017-3479196.html'],

    // ------------------------------------------------------------- NGỮ VĂN
    ['Ngữ văn', 2026, 'chinh-thuc', '', 'https://vnexpress.net/de-thi-van-thi-tot-nghiep-thpt-2026-chinh-xac-nhat-5083945.html'],
    ['Ngữ văn', 2025, 'chinh-thuc', '', 'https://vnexpress.net/de-van-thi-tot-nghiep-thpt-2025-4906247.html'],
    ['Ngữ văn', 2024, 'chinh-thuc', '', 'https://vnexpress.net/de-thi-van-tot-nghiep-thpt-2024-4762679.html'],
    ['Ngữ văn', 2023, 'chinh-thuc', '', 'https://vnexpress.net/vo-nhat-vao-de-van-thi-tot-nghiep-thpt-2023-4621623.html'],
    ['Ngữ văn', 2022, 'chinh-thuc', 'kèm gợi ý đáp án', 'https://vnexpress.net/de-va-goi-y-dap-an-mon-van-thi-tot-nghiep-thpt-4484681.html'],
    ['Ngữ văn', 2021, 'chinh-thuc', 'đợt 1', 'https://vnexpress.net/bai-tho-song-vao-de-ngu-van-tot-nghiep-thpt-4305565.html'],
    ['Ngữ văn', 2020, 'chinh-thuc', '', 'https://vnexpress.net/bai-dat-nuoc-vao-de-van-thi-tot-nghiep-thpt-4143642.html'],
    ['Ngữ văn', 2019, 'chinh-thuc', 'kèm hướng dẫn làm bài', 'https://vnexpress.net/de-va-huong-dan-lam-bai-ngu-van-thi-thpt-quoc-gia-3943076.html'],
    ['Ngữ văn', 2018, 'chinh-thuc', 'kèm gợi ý giải', 'https://vnexpress.net/goi-y-giai-de-ngu-van-thi-thpt-quoc-gia-3768357.html'],
    ['Ngữ văn', 2017, 'chinh-thuc', 'kèm gợi ý', 'https://vnexpress.net/de-va-goi-y-mon-van-ky-thi-thpt-quoc-gia-3602981.html'],
    ['Ngữ văn', 2025, 'tham-khao', 'Đề tham khảo (công bố 18/10/2024, PDF)', 'https://attachment.vnecdn.net/2024/10/18/02-NguVan-pdf_1729238300%5B1700000544%5D.pdf'],
    ['Ngữ văn', 2025, 'tham-khao', 'Đề minh họa cấu trúc mới (công bố 29/12/2023, PDF)', 'https://attachment.vnecdn.net/2023/12/29/1-Ngu-van-pdf.pdf'],
    ['Ngữ văn', 2024, 'tham-khao', 'Đề tham khảo (PDF)', 'https://attachment.vnecdn.net/2024/03/22/5-Ngu-van-De-tham-khao-2024-pdf.pdf'],
    ['Ngữ văn', 2023, 'tham-khao', 'Đề tham khảo (PDF)', 'https://attachment.vnecdn.net/2023/03/01/5-Ngu-van-De-tham-khao-K23-pdf.pdf'],
    ['Ngữ văn', 2022, 'tham-khao', 'Đề tham khảo (PDF)', 'https://attachment.vnecdn.net/2022/03/31/5-Ngu-van-pdf.pdf'],
    ['Ngữ văn', 2021, 'tham-khao', 'Đề tham khảo (PDF)', 'https://attachment.vnecdn.net/2021/03/31/6-Ngu-van-pdf.pdf'],
    ['Ngữ văn', 2020, 'tham-khao', 'Đề tham khảo lần 2 (công bố 7/5/2020, PDF)', 'https://attachment.vnecdn.net/2020/05/07/1-De-thi-tham-khao-TN-THPT-2020-Ngu-van-pdf_1588845556%5B1700000179%5D.pdf'],
    ['Ngữ văn', 2020, 'tham-khao', 'Đề minh họa lần 1 (công bố 3/4/2020, PDF)', 'https://attachment.vnecdn.net/2020/04/03/2-De-Nguvan-Thamkhao-K20-pdf.pdf'],
    ['Ngữ văn', 2019, 'tham-khao', 'Đề tham khảo', 'https://vnexpress.net/photo/thpt/de-ngu-van-tham-khao-trong-ky-thi-thpt-quoc-gia-2019-3850182.html'],
    ['Ngữ văn', 2018, 'tham-khao', 'Đề tham khảo', 'https://vnexpress.net/de-tham-khao-mon-ngu-van-thi-thpt-quoc-gia-2018-3703224.html'],
    ['Ngữ văn', 2017, 'tham-khao', 'Đề minh họa (công bố 5/10/2016)', 'https://vnexpress.net/photo/tuyen-sinh/de-minh-hoa-mon-van-ky-thi-thpt-quoc-gia-2017-3479230.html'],

    // ------------------------------------------------------------- TIẾNG ANH
    ['Tiếng Anh', 2026, 'chinh-thuc', '48 mã đề', 'https://vnexpress.net/48-ma-de-tieng-anh-thi-tot-nghiep-thpt-2026-chi-tiet-day-du-nhat-5083987.html'],
    ['Tiếng Anh', 2025, 'chinh-thuc', '48 mã đề', 'https://vnexpress.net/de-tieng-anh-thi-tot-nghiep-thpt-2025-tat-ca-48-ma-de-4906278.html'],
    ['Tiếng Anh', 2024, 'chinh-thuc', '', 'https://vnexpress.net/de-thi-mon-tieng-anh-thi-tot-nghiep-thpt-2024-4762801.html'],
    ['Tiếng Anh', 2023, 'chinh-thuc', '', 'https://vnexpress.net/de-thi-tieng-anh-tot-nghiep-thpt-2023-4621566.html'],
    ['Tiếng Anh', 2022, 'chinh-thuc', '24 mã đề, kèm gợi ý đáp án', 'https://vnexpress.net/de-va-goi-y-dap-an-24-ma-de-tieng-anh-4485364.html'],
    ['Tiếng Anh', 2021, 'chinh-thuc', 'đợt 1', 'https://vnexpress.net/de-tieng-anh-thi-tot-nghiep-thpt-4306424.html'],
    ['Tiếng Anh', 2020, 'chinh-thuc', 'kèm đáp án', 'https://vnexpress.net/de-va-dap-an-tieng-anh-thi-tot-nghiep-thpt-4144187.html'],
    ['Tiếng Anh', 2019, 'chinh-thuc', 'kèm đáp án', 'https://vnexpress.net/de-va-dap-an-tieng-anh-thi-thpt-quoc-gia-3943955.html'],
    ['Tiếng Anh', 2018, 'chinh-thuc', '', 'https://vnexpress.net/de-mon-tieng-anh-thi-thpt-quoc-gia-3769140.html'],
    ['Tiếng Anh', 2017, 'chinh-thuc', '24 mã đề (PDF từng mã)', 'https://vnexpress.net/24-ma-de-tieng-anh-thi-thpt-quoc-gia-3604449.html'],
    ['Tiếng Anh', 2025, 'tham-khao', 'Đề tham khảo (công bố 18/10/2024, PDF)', 'https://attachment.vnecdn.net/2024/10/18/12-TiengAnh-pdf.pdf'],
    ['Tiếng Anh', 2025, 'tham-khao', 'Đề minh họa cấu trúc mới (công bố 29/12/2023, PDF)', 'https://attachment.vnecdn.net/2023/12/29/12-Tieng-Anh-pdf.pdf'],
    ['Tiếng Anh', 2024, 'tham-khao', 'Đề tham khảo (PDF)', 'https://attachment.vnecdn.net/2024/03/22/9-Tieng-Anh-De-tham-khao-2024-pdf.pdf'],
    ['Tiếng Anh', 2023, 'tham-khao', 'Đề tham khảo (PDF)', 'https://attachment.vnecdn.net/2023/03/01/9-Tieng-Anh-De-tham-khao-K23-pdf.pdf'],
    ['Tiếng Anh', 2022, 'tham-khao', 'Đề tham khảo (PDF)', 'https://attachment.vnecdn.net/2022/03/31/9-Tieng-Anh-pdf.pdf'],
    ['Tiếng Anh', 2021, 'tham-khao', 'Đề tham khảo (PDF)', 'https://attachment.vnecdn.net/2021/04/01/9-Tieng-Anh-pdf.pdf'],
    ['Tiếng Anh', 2020, 'tham-khao', 'Đề tham khảo lần 2 (công bố 7/5/2020, PDF)', 'https://attachment.vnecdn.net/2020/05/07/9-De-thi-tham-khao-TN-THPT-2020-Tieng-Anh-pdf_1588845574%5B1700000179%5D.pdf'],
    ['Tiếng Anh', 2019, 'tham-khao', 'Đề tham khảo (PDF)', 'https://attachment.vnecdn.net/2018/12/06/9-De-TiengAnh-Thamkhao-K19-pdf.pdf'],
    ['Tiếng Anh', 2017, 'tham-khao', 'Đề minh họa (công bố 5/10/2016)', 'https://vnexpress.net/de-minh-hoa-tieng-anh-thi-thpt-quoc-gia-2017-3479210.html'],
];

/** Thêm bộ đề vào mục Tài liệu (đã duyệt, đứng tên Ban quản trị). Bỏ qua link đã có nên chạy lại không bị trùng. */
function seed_exam_docs(PDO $pdo): int {
    $admin = $pdo->query("SELECT id FROM users WHERE role = 'admin' ORDER BY id LIMIT 1")->fetchColumn();
    if (!$admin) return 0;
    $has = $pdo->prepare('SELECT 1 FROM documents WHERE external_url = ? LIMIT 1');
    $ins = $pdo->prepare('INSERT INTO documents(user_id, title, description, subject, grade, doc_type, external_url, status, reviewed_by, reviewed_at, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?)');
    $now = time(); $n = 0;
    foreach (SEED_DOCS as $i => [$subject, $year, $kind, $sub, $url]) {
        $has->execute([$url]);
        if ($has->fetchColumn()) continue;
        $exam = $year >= 2020 ? 'tốt nghiệp THPT' : 'THPT quốc gia';
        if ($kind === 'chinh-thuc') {
            $title = "Đề thi chính thức $exam $year – $subject" . ($sub ? " ($sub)" : '');
            $type = 'Đề thi chính thức các năm';
            $src = 'Đề gốc do Bộ GD&ĐT phát hành, được báo VnExpress đăng toàn văn ngay sau buổi thi. Phần gợi ý đáp án (nếu có) trong bài do giáo viên các trung tâm biên soạn; đáp án chính thức do Bộ GD&ĐT công bố.';
        } else {
            $title = "$sub – $subject, kỳ thi $exam $year";
            $type = 'Đề minh họa / tham khảo của Bộ';
            $src = 'Đề minh họa / tham khảo chính thức do Bộ GD&ĐT công bố để học sinh định hướng ôn tập' . (str_contains($url, '.pdf') ? ' (tệp PDF gốc).' : '.');
        }
        $fmt = $year >= 2025
            ? ($subject === 'Ngữ văn' ? 'Cấu trúc mới theo chương trình GDPT 2018: tự luận 120 phút, Đọc hiểu 4 điểm và Viết 6 điểm.'
                : ($subject === 'Toán' ? 'Cấu trúc mới theo chương trình GDPT 2018: 90 phút, 3 phần – trắc nghiệm nhiều lựa chọn, đúng/sai, trả lời ngắn.'
                    : 'Cấu trúc mới theo chương trình GDPT 2018: 40 câu, 50 phút.'))
            : 'Đề theo chương trình cũ (2006), khác cấu trúc thi hiện nay – dùng để ôn kiến thức và luyện kỹ năng.';
        $desc = $src . "\n\n" . $fmt . "\n\nNguồn: " . parse_url($url, PHP_URL_HOST) . ' – bấm "Mở liên kết" để xem đề. Ban quản trị đã kiểm tra liên kết, năm và môn thi.';
        $ts = $now - (2030 - $year) * 3600 - ($kind === 'tham-khao' ? 1800 : 0) - $i;
        $ins->execute([$admin, mb_substr($title, 0, 150), $desc, $subject, 'Ôn thi tốt nghiệp THPT', $type, $url, 'approved', $admin, $now, $ts]);
        $n++;
    }
    return $n;
}
