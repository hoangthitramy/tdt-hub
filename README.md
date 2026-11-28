# TDT Hub

Trang cộng đồng và học tập cho học sinh, cựu học sinh THPT Tống Duy Tân (Thanh Hóa): bảng tin, hỏi đáp bài tập, tài liệu ôn thi, câu lạc bộ, danh bạ cựu học sinh và confession ẩn danh. Cài được như ứng dụng trên điện thoại (PWA).

🌐 **Website:** https://truongthpttongduytan.page.gd

📱 **Cài ứng dụng:** https://truongthpttongduytan.page.gd/cai-ung-dung

Dự án cá nhân do học sinh thực hiện, **không phải** website chính thức của nhà trường.

## Tính năng

- **Bảng tin**: bài viết có ảnh (tối đa 6), video, bình chọn, nền màu; 6 loại cảm xúc; bình luận kèm ảnh/video; `#hashtag`, `@nhắc tên`; bảng thành viên tích cực theo tuần.
- **Hỏi đáp**: diễn đàn theo chuyên mục, đánh dấu đã giải đáp, ghim/khoá chủ đề.
- **Tài liệu ôn thi**: tải tệp hoặc gắn liên kết, lọc theo môn/khối/loại, kiểm duyệt trước khi đăng. Có sẵn bộ đề thi tốt nghiệp chính thức và đề minh họa của Bộ GD&ĐT (Toán, Ngữ văn, Tiếng Anh).
- **Câu lạc bộ** và **danh bạ cựu học sinh**.
- **Confession ẩn danh**: kiểm duyệt trước khi đăng, mã tra cứu trạng thái, cảnh báo nội dung nhạy cảm.
- **Tài khoản**: xác minh email bằng mã 6 số, quên mật khẩu, ảnh đại diện/ảnh bìa, thông báo trong web và qua email.
- **Quản trị**: duyệt nội dung, xử lý báo cáo vi phạm, quản lý thành viên và lịch sử hoạt động, cấu hình email, nhật ký thao tác.
- **PWA**: manifest, service worker, trang ngoại tuyến, nút cài đặt; giao diện sáng/tối.

## Công nghệ

- PHP 8 thuần (không framework), MySQL qua PDO, không cần Composer hay bước build.
- HTML render phía máy chủ; JavaScript thuần chỉ để tăng trải nghiệm (trang vẫn dùng được khi tắt JS).
- Gửi email qua SMTP (Gmail) bằng client tự viết, hàng đợi thư xử lý sau khi trả trang.
- Chạy được trên hosting PHP miễn phí (InfinityFree).

## Bảo mật

- Mật khẩu băm bằng `password_hash` (bcrypt); phiên đăng nhập lưu dạng băm SHA-256.
- Chống CSRF (double-submit cookie), giới hạn tần suất theo IP/tài khoản, mã xác minh lưu dạng HMAC.
- Ảnh tải lên được mã hoá lại bằng GD (xoá metadata, giới hạn kích thước); video kiểm tra định dạng theo nội dung tệp.
- Tiêu đề bảo mật: Content-Security-Policy, HSTS, X-Frame-Options, nosniff, Referrer-Policy, Permissions-Policy.
- Mật khẩu ứng dụng Gmail được mã hoá trước khi lưu.

## Cấu trúc thư mục

```
index.php            Bộ định tuyến và tiêu đề bảo mật
sw.js                Service worker (đặt ở gốc để phủ toàn bộ website)
app/
  core.php           Hàm dùng chung: CSDL, phiên, CSRF, giới hạn tần suất, mã hoá
  schema.php         Tạo bảng và nâng cấp CSDL theo phiên bản
  views.php          Khung trang, header, menu, phân trang
  mailer.php         SMTP, hàng đợi thư, mã xác minh
  media.php          Xử lý ảnh/video tải lên
  install.php        Trình cài đặt lần đầu
  seed_docs.php      Bộ đề thi có sẵn cho mục Tài liệu
  routes/            Mỗi tệp là một khu vực: auth, feed, forum, documents, clubs, alumni, confessions, profile, admin…
public/              CSS, JS, ảnh, manifest, trang ngoại tuyến
media/               Ảnh/video người dùng tải lên (không đưa lên Git)
docs/                Hướng dẫn triển khai
tools/dev-router.php Router để chạy ở máy bằng php -S
```

## Chạy ở máy

Cần PHP 8.1+ (có `pdo_mysql`, `gd`, `mbstring`, `openssl`) và MySQL.

```bash
mysql -u root -e "CREATE DATABASE tdt CHARACTER SET utf8mb4"
php -S localhost:8000 -t . tools/dev-router.php
```

Mở http://localhost:8000, trình cài đặt sẽ hỏi thông tin database và tạo tài khoản Quản trị viên. Cấu hình được lưu vào `app/config.php` (đã có trong `.gitignore`).

## Triển khai

Xem [docs/trien-khai.md](docs/trien-khai.md).

## Ghi chú

- Nội dung bộ đề có sẵn là **liên kết** tới nguồn công khai (đề do Bộ GD&ĐT phát hành), website không lưu lại tệp của bên thứ ba.
- Dữ liệu người dùng phần lớn là học sinh: cần giữ kín `app/config.php`, sao lưu database định kỳ và chỉ cấp quyền quản trị cho người tin cậy.
