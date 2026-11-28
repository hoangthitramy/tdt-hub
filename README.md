# TDT Hub

Website cộng đồng cho học sinh và cựu học sinh THPT Tống Duy Tân (Thanh Hóa). Dự án cuối môn, đang chạy thử với người dùng thật.

- Website: https://truongthpttongduytan.page.gd
- Cài như ứng dụng trên điện thoại: https://truongthpttongduytan.page.gd/cai-ung-dung

Đây là dự án cá nhân, không phải website chính thức của nhà trường.

## Chức năng

- Bảng tin: đăng bài kèm ảnh/video, bình chọn, cảm xúc, bình luận, hashtag, nhắc tên.
- Hỏi đáp theo chuyên mục, đánh dấu câu hỏi đã được giải đáp.
- Tài liệu ôn thi: tải tệp hoặc gắn link, lọc theo môn/khối, duyệt trước khi đăng. Có sẵn link tới đề thi tốt nghiệp chính thức và đề minh họa của Bộ GD&ĐT (Toán, Văn, Anh).
- Câu lạc bộ, danh bạ cựu học sinh, trang cá nhân.
- Confession ẩn danh, có kiểm duyệt và mã tra cứu.
- Đăng ký bằng email (mã xác minh), quên mật khẩu, thông báo.
- Trang quản trị: duyệt nội dung, xử lý báo cáo, quản lý thành viên, nhật ký thao tác.
- PWA: cài lên màn hình chính, có trang ngoại tuyến, giao diện sáng/tối.

## Công nghệ

PHP 8 (không dùng framework), MySQL/PDO, HTML render phía server, JavaScript thuần. Không cần Composer hay bước build. Đang chạy trên hosting miễn phí InfinityFree.

Một số điểm kỹ thuật:

- Router tự viết trong `index.php`, mỗi khu vực chức năng là một tệp trong `app/routes/`.
- Gửi mail bằng SMTP client tự viết, có hàng đợi thư chạy sau khi trả response (hosting miễn phí không có cron).
- Nâng cấp database theo `SCHEMA_VERSION`, tự chạy ở lần truy cập đầu sau khi cập nhật.
- Service worker cache tệp tĩnh để giảm số request tới hosting (bị giới hạn lượt truy cập mỗi ngày).

Bảo mật: mật khẩu bcrypt, token phiên lưu dạng hash, chống CSRF, giới hạn tần suất đăng nhập/gửi mã, ảnh upload được encode lại bằng GD, header CSP/HSTS.

## Cấu trúc

```
index.php          router, header bảo mật
sw.js              service worker
app/
  core.php         hàm dùng chung (DB, phiên, CSRF, rate limit)
  schema.php       tạo bảng, nâng cấp database
  views.php        layout, header, phân trang
  mailer.php       SMTP, hàng đợi thư, mã xác minh
  media.php        xử lý ảnh/video upload
  install.php      trang cài đặt lần đầu
  seed_docs.php    danh sách đề thi có sẵn
  routes/          auth, feed, forum, documents, clubs, alumni, confessions, profile, admin
public/            css, js, ảnh, manifest
docs/              hướng dẫn triển khai
tools/             router để chạy bằng php -S
```

## Chạy ở máy

Cần PHP 8.1+ (pdo_mysql, gd, mbstring, openssl) và MySQL.

```bash
mysql -u root -e "CREATE DATABASE tdt CHARACTER SET utf8mb4"
php -S localhost:8000 -t . tools/dev-router.php
```

Mở http://localhost:8000 và làm theo trang cài đặt. Cấu hình được lưu vào `app/config.php` (không đưa lên Git).

Triển khai lên hosting: xem [docs/trien-khai.md](docs/trien-khai.md).

## Còn thiếu / dự định

- Sao lưu database tự động.
- Chuyển sang tên miền và hosting riêng khi số người dùng tăng.
- Đề thi cho các môn tự chọn.
