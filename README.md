<div align="center">

<img src="public/img/logo.png" alt="Logo TDT Hub" width="96">

# TDT Hub

**Cộng đồng học tập cho học sinh và cựu học sinh THPT Tống Duy Tân (Thanh Hóa)**

Hỏi bài · Ôn thi · Câu lạc bộ · Kết nối cựu học sinh

[![Website](https://img.shields.io/badge/website-truongthpttongduytan.page.gd-1e3a8a?style=flat-square)](https://truongthpttongduytan.page.gd)
[![PHP](https://img.shields.io/badge/PHP-8.1%2B-777bb4?style=flat-square&logo=php&logoColor=white)](#công-nghệ)
[![MySQL](https://img.shields.io/badge/MySQL-5.7%2B-4479a1?style=flat-square&logo=mysql&logoColor=white)](#công-nghệ)
[![PWA](https://img.shields.io/badge/PWA-cài_được_trên_điện_thoại-5a0fc8?style=flat-square)](https://truongthpttongduytan.page.gd/cai-ung-dung)
![Trạng thái](https://img.shields.io/badge/trạng_thái-chạy_thử-f5b301?style=flat-square)

[**Vào website**](https://truongthpttongduytan.page.gd) · [**Cài như ứng dụng**](https://truongthpttongduytan.page.gd/cai-ung-dung) · [Chạy ở máy](#chạy-ở-máy) · [Triển khai](docs/trien-khai.md)

<img src="docs/anh/trang-gioi-thieu.jpg" alt="Trang giới thiệu TDT Hub" width="820">

</div>

> [!NOTE]
> Đây là **dự án cuối môn** do học sinh tự làm và vận hành, **không phải website chính thức của nhà trường**. Website đang chạy thử với người dùng thật, mọi góp ý xin gửi ở mục *Diễn đàn → Góp ý*.

## Giới thiệu

Học sinh trong trường thường hỏi bài, chia sẻ đề và tìm anh chị khóa trên qua nhiều nhóm chat rời rạc, nội dung trôi đi rất nhanh. TDT Hub gom những việc đó về một chỗ:

- **Một nơi để hỏi và tìm lại câu trả lời**: câu hỏi xếp theo chuyên mục, có đánh dấu "Đã giải đáp".
- **Kho đề ôn thi dùng được ngay**: sẵn **61 đề** tốt nghiệp chính thức và đề minh họa của Bộ GD&ĐT (Toán, Ngữ văn, Tiếng Anh, 2017–2026).
- **An toàn cho học sinh**: tài liệu và confession đều được duyệt trước khi đăng, có báo cáo vi phạm và nhật ký quản trị.
- **Dùng tốt trên điện thoại**: cài lên màn hình chính như một ứng dụng, có giao diện sáng/tối.

## Ảnh giao diện

<table>
  <tr>
    <td width="60%"><img src="docs/anh/bang-tin-may-tinh-toi.jpg" alt="Bảng tin trên máy tính, giao diện tối"></td>
    <td><img src="docs/anh/bang-tin-dien-thoai-light.jpg" alt="Bảng tin trên điện thoại, giao diện sáng"></td>
    <td><img src="docs/anh/bang-tin-dien-thoai-dark.jpg" alt="Bảng tin trên điện thoại, giao diện tối"></td>
  </tr>
  <tr>
    <td align="center"><sub>Máy tính · giao diện tối</sub></td>
    <td align="center"><sub>Điện thoại · sáng</sub></td>
    <td align="center"><sub>Điện thoại · tối</sub></td>
  </tr>
</table>

## Chức năng

| Khu vực | Có gì |
|---|---|
| 📝 **Bảng tin** | Đăng bài kèm ảnh/video, bình chọn, nền màu; thả cảm xúc, bình luận kèm ảnh, `#hashtag`, `@nhắc tên`, xu hướng tuần |
| ❓ **Hỏi đáp** | Chủ đề theo chuyên mục, trả lời, đánh dấu đã giải đáp, ghim/khóa chủ đề |
| 📚 **Tài liệu ôn thi** | Tải tệp hoặc gắn link, lọc theo môn/khối/loại, xem trước, duyệt trước khi đăng |
| 🎨 **Câu lạc bộ** | Tham gia/rời CLB, bài đăng hoạt động riêng của từng CLB |
| 🎓 **Cựu học sinh** | Tìm theo năm tốt nghiệp, trường đại học, nghề nghiệp |
| 💌 **Confession** | Gửi ẩn danh, kiểm duyệt, mã tra cứu trạng thái, lọc từ nhạy cảm |
| 👤 **Tài khoản** | Đăng ký bằng email (mã 6 số), quên mật khẩu, trang cá nhân, ảnh đại diện/ảnh bìa, đăng xuất mọi thiết bị |
| 🔔 **Tiện ích** | Thông báo, tìm kiếm, đếm ngược ngày thi tốt nghiệp, điểm hoạt động |
| 🛡️ **Quản trị** | Duyệt tài liệu/confession, xử lý báo cáo, quản lý thành viên, tin tức, chuyên mục, cấu hình email, nhật ký thao tác, tải bản sao lưu `.sql` |
| 📱 **PWA** | Cài lên màn hình chính, trang ngoại tuyến, cache tệp tĩnh |

## Công nghệ

| | |
|---|---|
| Ngôn ngữ | PHP 8.1+ thuần, **không framework, không Composer, không bước build** |
| Cơ sở dữ liệu | MySQL/MariaDB qua PDO |
| Giao diện | HTML render phía server, CSS và JavaScript thuần |
| Hosting | InfinityFree (miễn phí) |

**Điểm kỹ thuật đáng chú ý**

- **Router tự viết** trong `index.php`; mỗi khu vực chức năng là một tệp trong `app/routes/`.
- **SMTP client tự viết** với hàng đợi thư, gửi sau khi đã trả trang cho người dùng (hosting miễn phí không có cron).
- **Tự nâng cấp database** theo `SCHEMA_VERSION` ở lần truy cập đầu sau khi cập nhật mã.
- **Chịu được hosting yếu**: service worker cache tệp tĩnh để tiết kiệm lượt truy cập, tự thử lại và hiện trang chờ khi máy chủ báo quá tải (508).

**Bảo mật**

- Mật khẩu băm bằng bcrypt; token phiên chỉ lưu dạng hash.
- Chống CSRF cho mọi yêu cầu POST, escape toàn bộ nội dung người dùng khi hiển thị.
- Giới hạn tần suất đăng nhập sai, gửi mã xác minh, tạo tài khoản.
- Ảnh tải lên được encode lại bằng GD để loại bỏ mã độc và dữ liệu EXIF.
- Header CSP, HSTS, `X-Frame-Options`; chặn truy cập trực tiếp `app/`, `storage/`.

## Cấu trúc thư mục

```text
tdt-web/
├── index.php           # router, header bảo mật, xử lý lỗi
├── sw.js               # service worker
├── app/
│   ├── core.php        # DB, phiên đăng nhập, CSRF, rate limit
│   ├── schema.php      # tạo bảng, nâng cấp database
│   ├── views.php       # layout, header, phân trang
│   ├── mailer.php      # SMTP, hàng đợi thư, mã xác minh
│   ├── media.php       # xử lý ảnh/video tải lên
│   ├── install.php     # trang cài đặt lần đầu
│   ├── seed_docs.php   # danh sách đề thi có sẵn
│   └── routes/         # auth, home, feed, forum, documents, clubs,
│                       # alumni, confessions, profile, admin
├── public/             # css, js, ảnh, manifest, trang ngoại tuyến
├── docs/               # hướng dẫn triển khai, ảnh cho README
└── tools/              # router để chạy bằng php -S
```

## Chạy ở máy

Cần **PHP 8.1+** (bật `pdo_mysql`, `gd`, `mbstring`, `openssl`) và **MySQL**.

```bash
mysql -u root -e "CREATE DATABASE tdt CHARACTER SET utf8mb4"
```

```bash
php -S localhost:8000 -t . tools/dev-router.php
```

Mở <http://localhost:8000> rồi làm theo trang cài đặt (nhập thông tin database, tạo tài khoản Quản trị viên). Cấu hình được lưu vào `app/config.php`, tệp này **không** đưa lên Git.

Đưa lên hosting: xem [docs/trien-khai.md](docs/trien-khai.md).

## Lộ trình

- [x] Bảng tin, hỏi đáp, tài liệu, câu lạc bộ, cựu học sinh, confession
- [x] Trang quản trị, kiểm duyệt, báo cáo vi phạm
- [x] PWA, giao diện sáng/tối, giao diện điện thoại
- [x] Tải bản sao lưu database từ trang quản trị, có nhắc khi quá 7 ngày chưa sao lưu
- [ ] Sao lưu database tự động
- [ ] Đề thi cho các môn tự chọn
- [ ] Tên miền và hosting riêng khi số người dùng tăng

## Góp ý và báo lỗi

- Trên website: **Diễn đàn → Góp ý** (cách này được theo dõi và trả lời từng ý).
- Trên GitHub: mở một [Issue](../../issues), ghi rõ trang bị lỗi, thiết bị đang dùng và kèm ảnh chụp màn hình nếu có.

---

<div align="center"><sub>Làm bởi học sinh THPT Tống Duy Tân · Dự án cá nhân, không phải kênh thông tin chính thức của nhà trường</sub></div>
