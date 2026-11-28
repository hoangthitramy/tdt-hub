# Triển khai lên hosting PHP (ví dụ InfinityFree)

Yêu cầu: PHP 8.1+ (có PDO MySQL, GD, mbstring, openssl), MySQL 5.7+/MariaDB, Apache có `mod_rewrite`.

## 1. Tạo cơ sở dữ liệu

Trong bảng điều khiển hosting, tạo một database MySQL và ghi lại: máy chủ (host), tên database, tên người dùng, mật khẩu.

## 2. Tải mã nguồn lên

Đưa **nội dung** của kho mã (không cần `docs/`, `tools/`, `README.md`) vào thư mục gốc của website, thường là `htdocs/` hoặc `public_html/`.

Trên InfinityFree có thể nén thành `.zip` rồi dùng **File Manager → Upload & Unzip** cho nhanh.

Cần đảm bảo thư mục `media/` ghi được (quyền 755).

## 3. Chạy trình cài đặt

Mở tên miền trên trình duyệt. Khi chưa có `app/config.php`, website tự hiện trang cài đặt:

1. Nhập thông tin database.
2. Nhập địa chỉ website (có `https://`).
3. Tạo tài khoản Quản trị viên.

Trình cài đặt tạo bảng, dữ liệu mẫu (chuyên mục diễn đàn, câu lạc bộ) và tệp `app/config.php`.

> Làm bước này ngay sau khi tải mã nguồn lên: trước khi cài xong, ai mở website cũng thấy trang cài đặt.

## 4. Bật gửi email (tuỳ chọn, nên làm)

Website gửi mã xác minh, mã quên mật khẩu và thông báo qua SMTP.

1. Bật xác minh 2 bước cho tài khoản Gmail dùng để gửi thư.
2. Tạo **Mật khẩu ứng dụng** tại https://myaccount.google.com/apppasswords.
3. Vào **Quản trị → Email**, nhập địa chỉ Gmail và mật khẩu ứng dụng, bấm **Gửi thư thử**.

Mật khẩu ứng dụng được mã hoá trước khi lưu vào database.

## 5. Cập nhật phiên bản

- Chép đè các tệp đã thay đổi, giữ nguyên `app/config.php` và thư mục `media/`.
- Khi `SCHEMA_VERSION` trong `app/schema.php` tăng, database được nâng cấp tự động ở lần truy cập đầu tiên.
- Tăng `APP_VERSION` trong `app/core.php` mỗi khi sửa CSS/JS để trình duyệt tải bản mới.

## 6. Sao lưu

Định kỳ xuất database (phpMyAdmin → Export) và tải thư mục `media/` về máy.
