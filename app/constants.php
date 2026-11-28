<?php
declare(strict_types=1);

const SUBJECTS = ['Toán', 'Ngữ văn', 'Tiếng Anh', 'Vật lí', 'Hóa học', 'Sinh học', 'Lịch sử', 'Địa lí',
    'GD Kinh tế & Pháp luật', 'Tin học', 'Công nghệ', 'Kỹ năng & Khác'];
const GRADES = ['Lớp 10', 'Lớp 11', 'Lớp 12', 'Ôn thi tốt nghiệp THPT', 'Ôn thi ĐGNL / ĐGTD'];
const DOC_TYPES = ['Đề thi thử', 'Đề thi chính thức các năm', 'Đề minh họa / tham khảo của Bộ', 'Đề kiểm tra / Đề cương', 'Chuyên đề / Lý thuyết',
    'Bài tập & lời giải', 'Sơ đồ tư duy / Tóm tắt', 'Khác'];
const CONF_TAGS = ['Học tập', 'Tình bạn', 'Crush', 'Thầy cô', 'Gia đình', 'Tâm sự', 'Hài hước', 'Góp ý', 'Khác'];
const USER_TYPES = ['student' => 'Học sinh', 'alumni' => 'Cựu học sinh', 'teacher' => 'Giáo viên', 'parent' => 'Phụ huynh', 'other' => 'Khác'];
const ROLES = ['member' => 'Thành viên', 'mod' => 'Điều hành viên', 'admin' => 'Quản trị viên'];
const ALLOWED_EXT = [
    'pdf' => 'application/pdf',
    'doc' => 'application/msword',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'ppt' => 'application/vnd.ms-powerpoint',
    'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
    'xls' => 'application/vnd.ms-excel',
    'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    'txt' => 'text/plain',
    'zip' => 'application/zip',
    'rar' => 'application/vnd.rar',
    'png' => 'image/png',
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
];
// Từ khoá gợi ý người viết có thể đang gặp khủng hoảng -> hiển thị hỗ trợ & báo ngay cho Ban quản trị
const SENSITIVE_WORDS = ['tự tử', 'tu tu', 'muốn chết', 'muon chet', 'không muốn sống', 'khong muon song', 'tự làm hại',
    'rạch tay', 'rach tay', 'kết thúc cuộc đời', 'bị bắt nạt', 'bi bat nat', 'bị đánh', 'bị xâm hại', 'trầm cảm', 'tram cam'];
const AVATAR_COLORS = ['#2563eb', '#7c3aed', '#db2777', '#dc2626', '#ea580c', '#16a34a', '#0891b2', '#4f46e5', '#b45309', '#0f766e'];
// Cảm xúc cho bài viết
const REACTIONS = ['love' => ['❤️', 'Thương'], 'haha' => ['😂', 'Haha'], 'wow' => ['😮', 'Wow'], 'sad' => ['😢', 'Buồn'], 'clap' => ['👏', 'Cổ vũ'], 'fire' => ['🔥', 'Đỉnh']];
// Nền màu cho trạng thái ngắn
const POST_BGS = ['sunset' => 'Hoàng hôn', 'ocean' => 'Biển xanh', 'mint' => 'Bạc hà', 'grape' => 'Nho tím', 'gold' => 'Vàng TDT', 'night' => 'Đêm sao'];
const QUICK_EMOJIS = ['😀', '😂', '🥰', '😎', '🤩', '😭', '😡', '🙏', '👍', '👏', '🔥', '💯', '🎉', '💖', '📚', '✍️', '🏆', '⚽', '🎶', '🌸'];
const RESERVED_USERNAMES = ['admin', 'quantri', 'bqt', 'moderator', 'system', 'root', 'tongduytan', 'administrator'];

const DEFAULT_SETTINGS = [
    'school_name' => 'Trường THPT Tống Duy Tân',
    'brand_name' => 'TDT Hub',
    'site_name' => 'Cộng đồng học sinh THPT Tống Duy Tân',
    'tagline' => 'Kết nối – Chia sẻ – Cùng tiến bộ',
    'address' => 'Xã Biện Thượng, tỉnh Thanh Hóa',
    'contact_email' => '',
    'contact_phone' => '',
    'facebook_url' => '',
    'school_official_url' => '',
    'exam_date' => '2027-06-11',
    'exam_label' => 'Kỳ thi tốt nghiệp THPT 2027 (ngày dự kiến)',
    'allow_registration' => '1',
    'confession_require_login' => '0',
    'confession_prefix' => 'TDT',
    'banned_words' => 'đm, dm, vcl, vkl, đéo, địt, lồn, cặc, đĩ, óc chó, ngu như',
    // Email (Gmail SMTP)
    'mail_enabled' => '0',
    'mail_host' => 'smtp.gmail.com',
    'mail_port' => '465',
    'mail_secure' => 'ssl',
    'mail_user' => '',
    'mail_pass' => '',
    'mail_from_name' => 'THPT Tống Duy Tân',
    'require_email_verify' => '1',
    'about' => "TDT Hub là trang cộng đồng do học sinh tự lập và vận hành, không phải kênh thông tin chính thức của nhà trường. Đây là nơi học sinh, cựu học sinh Trường THPT Tống Duy Tân giao lưu, chia sẻ tài liệu ôn thi, sinh hoạt câu lạc bộ và tâm sự cùng nhau.\n\nTrường mang tên Tống Duy Tân (1838–1892) – nhà khoa bảng, lãnh tụ phong trào Cần Vương ở xứ Thanh, người con của quê hương Biện Thượng.\n\nBan quản trị có thể chỉnh sửa nội dung giới thiệu này trong mục Quản trị → Cài đặt.",
    'privacy' => "**1. Chúng tôi thu thập gì?**\nHọ tên, tên đăng nhập, email, lớp/năm tốt nghiệp và những gì bạn tự đăng (bài viết, bình luận, ảnh, video, tài liệu). Hệ thống ghi thời gian, địa chỉ IP và loại thiết bị khi bạn đăng nhập để bảo vệ tài khoản.\n\n**2. Dùng để làm gì?**\nĐể bạn sử dụng cổng cộng đồng, gửi mã xác minh và thông báo qua email, ngăn chặn lạm dụng và bảo vệ học sinh. Chúng tôi không bán, không quảng cáo và không chia sẻ dữ liệu cho bên thứ ba.\n\n**3. Ai xem được?**\nThành viên đã đăng nhập xem được bài viết và hồ sơ công khai của bạn. Email, lịch sử đăng nhập và người gửi confession chỉ Quản trị viên của trường xem được, và chỉ dùng khi cần hỗ trợ hoặc xử lý vi phạm nghiêm trọng.\n\n**4. Mật khẩu**\nMật khẩu được mã hoá một chiều – không ai xem được, kể cả Quản trị viên.\n\n**5. Quyền của bạn**\nBạn có thể sửa thông tin, xoá bài viết của mình bất cứ lúc nào, tắt email thông báo trong Cài đặt tài khoản, hoặc đề nghị Ban quản trị xoá hẳn tài khoản.\n\n**6. Học sinh dưới 16 tuổi**\nNên trao đổi với cha mẹ trước khi đăng ký và không đăng thông tin cá nhân (số điện thoại, địa chỉ nhà) lên cộng đồng.\n\nMọi thắc mắc xin liên hệ Ban quản trị qua thầy cô chủ nhiệm hoặc mục Góp ý trên diễn đàn.",
    'rules' => "1. Tôn trọng mọi người: không xúc phạm, miệt thị, phân biệt đối xử, bắt nạt hay quấy rối bất kỳ ai.\n2. Không đăng thông tin cá nhân của người khác (họ tên đầy đủ kèm lớp, số điện thoại, địa chỉ, ảnh) khi chưa được đồng ý – kể cả trong confession.\n3. Không đăng nội dung đồi trụy, bạo lực, cờ bạc, quảng cáo, lừa đảo, vi phạm pháp luật.\n4. Tài liệu chia sẻ phải ghi rõ nguồn, không vi phạm bản quyền, không bán tài liệu.\n5. Confession được ẩn danh với các thành viên, nhưng Ban quản trị có thể truy vết trong trường hợp vi phạm nghiêm trọng để bảo vệ học sinh.\n6. Mọi bài confession đều được duyệt trước khi đăng. Bài viết vi phạm sẽ bị gỡ, tài khoản vi phạm nhiều lần sẽ bị khoá.\n7. Nếu bạn đang gặp chuyện buồn, bị bắt nạt hoặc cần được giúp đỡ: hãy nói với thầy cô chủ nhiệm, phòng tư vấn tâm lý của trường hoặc gọi Tổng đài quốc gia bảo vệ trẻ em 111 (miễn phí, 24/7).",
];
