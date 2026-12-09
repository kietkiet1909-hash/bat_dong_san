# An Cư Realty

Website đăng tin và tìm kiếm bất động sản bằng PHP MVC nhẹ, MySQL và JavaScript thuần. Giao diện hỗ trợ tiếng Việt, tiếng Anh và tiếng Nhật; tối ưu để chạy trong thư mục con của XAMPP `htdocs`.

## 1. Phân tích sản phẩm

- **Mục tiêu:** kết nối người mua/thuê với người đăng tin; mỗi tin được quản trị viên duyệt trước khi công khai.
- **Nhóm người dùng:** khách chưa đăng nhập, thành viên/người đăng tin, quản trị viên.
- **Quyền:** khách xem/tìm kiếm và gửi yêu cầu tư vấn; thành viên quản lý hồ sơ, tin của mình, yêu thích và hộp thư tư vấn; admin duyệt tin, quản lý trạng thái tài khoản và xem thống kê.
- **Nghiệp vụ chính:** tìm/lọc/phân trang tin mua bán và cho thuê; chi tiết tin; gửi liên hệ; đăng/cập nhật/xóa tin; lưu tin; xác thực tài khoản; quản lý hồ sơ/mật khẩu; duyệt tin; quản lý thành viên.
- **Trang công khai:** trang chủ, kết quả tìm kiếm, chi tiết bất động sản, đăng nhập, đăng ký, quên/đặt lại mật khẩu, trang lỗi.
- **Trang tài khoản:** tổng quan, hồ sơ/đổi mật khẩu, tin của tôi, tin đã lưu, yêu cầu tư vấn, biểu mẫu đăng/chỉnh sửa tin.
- **Trang quản trị:** tổng quan, quản lý/duyệt tin, quản lý trạng thái tài khoản.
- **Luồng đăng tin:** đăng ký/đăng nhập → gửi tin → trạng thái chờ duyệt → admin duyệt/từ chối → tin đã duyệt xuất hiện ở tìm kiếm → khách gửi yêu cầu tư vấn → chủ tin xem hộp thư.
- **Dữ liệu/quan hệ:** `users` sở hữu nhiều `properties`; bản dịch tin nằm ở `property_translations`; `favorites` liên kết user/tin; `inquiries` thuộc tin và có thể liên kết tài khoản; `password_resets` chứa hash token; `activity_logs` lưu thao tác quản trị.
- **Tình huống lỗi:** dữ liệu thiếu/sai, email trùng, đăng nhập sai/khóa tạm, tài khoản bị khóa, token hết hạn, CSRF không hợp lệ, truy cập sai quyền, tin không tồn tại, DB/SMTP không sẵn sàng.
- **Bảo mật:** PDO prepared statements, encode HTML, CSRF cho mọi POST, session strict/HttpOnly/SameSite, session ID đổi sau đăng nhập, khóa 5 lần đăng nhập sai trong 15 phút, hash mật khẩu/token, phân quyền server-side, bảo vệ thư mục nội bộ bằng `.htaccess`.
- **Hiệu năng/mở rộng:** index theo trạng thái/loại/khu vực/giá và chủ sở hữu; truy vấn giới hạn 9 kết quả/trang; hỗ trợ nội dung dịch theo ngôn ngữ và mở rộng danh sách ngôn ngữ.
- **Sơ đồ luồng:** Khách → tìm/lọc → chi tiết → gửi tư vấn → Chủ tin nhận yêu cầu. Thành viên → đăng tin → chờ duyệt → Admin duyệt → công khai. Admin → quản lý người dùng/tin.

## 2. Cấu trúc dự án

```text
.
├── app/
│   ├── Controllers/       # Auth, listing, account, admin
│   ├── Helpers/           # Dịch, escape, URL, session, CSRF
│   ├── Middleware/        # Xác thực/phân quyền và CSRF
│   ├── Models/            # PDO repositories
│   └── Services/          # Validation nghiệp vụ và SMTP
├── bin/create-admin.php   # Tạo admin bằng CLI, không có mật khẩu mẫu
├── config/                # Cấu hình ứng dụng và PDO
├── database/database.sql  # Schema MySQL 8
├── languages/             # vi, en, ja
├── public/assets/         # CSS, JavaScript, SVG
├── routes/web.php          # Bản đồ route
├── resources/views/       # Layout, component, trang, lỗi
├── storage/logs/          # Nhật ký PHP (không public)
├── index.php              # Front controller/router
├── sitemap.php             # Sitemap XML theo tin đã duyệt
└── .env.example
```

## 3. Yêu cầu

- XAMPP với **PHP 8.1+**, **MySQL 8+**, Apache 2.4.
- PHP extensions: `PDO`, `pdo_mysql`, `mbstring`, `openssl`, `filter`, `fileinfo`.
- Apache `mod_rewrite` và `AllowOverride All` cho thư mục dự án. Trên XAMPP, `mod_rewrite` thường được bật sẵn trong `C:\xampp\apache\conf\httpd.conf`.
- SMTP không bắt buộc cho đăng ký/đăng nhập và nghiệp vụ chính. Production cần SMTP để email đặt lại mật khẩu.

## 4. Cài đặt XAMPP

1. Cài XAMPP, mở XAMPP Control Panel và Start **Apache** + **MySQL**.
2. Copy thư mục dự án vào `C:\xampp\htdocs\bất động sản` (hoặc thư mục con khác).
3. Mở `http://localhost/phpmyadmin`, chọn **Import**, tải lên `database/database.sql` rồi chạy import. Script tạo DB `ancu_realty` và các bảng InnoDB/utf8mb4.
4. Sao chép `.env.example` thành `.env`. Mặc định dùng XAMPP MySQL: host `127.0.0.1`, port `3306`, user `root`, password trống. Nếu MySQL có mật khẩu, điền `DB_PASSWORD`.
5. Để `APP_URL=` trống khi chạy trong thư mục con; ứng dụng tự lấy đường dẫn từ Apache. Với triển khai thực tế, đặt URL gốc đầy đủ, ví dụ `https://example.com/realty` (bắt buộc nếu gửi email đặt lại mật khẩu).
6. Ghi log nằm trong `storage/logs`. Thư mục cần ghi được tạo tự động; tài khoản chạy Apache phải có quyền ghi vào `storage/logs`. Không cần quyền ghi cho `public/uploads` vì phiên bản này không nhận upload file.
7. Mở `http://localhost/bất%20động%20sản/` (hoặc tên thư mục đã chọn). Nếu Apache không nhận đường dẫn Unicode, đổi tên thư mục thành `ancu-realty` và truy cập `http://localhost/ancu-realty/`.

## 5. Tạo quản trị viên an toàn

Sau khi import DB, mở PowerShell tại thư mục dự án:

```powershell
C:\xampp\php\php.exe bin\create-admin.php admin@example.com "Site Admin"
```

Nhập mật khẩu có ít nhất 10 ký tự tại lời nhắc. Không có tài khoản/mật khẩu admin mặc định trong SQL. Lệnh CLI từ chối email trùng và luôn dùng `password_hash()`. Đăng nhập rồi mở mục **Quản trị**.

## 6. Kiểm tra chức năng

1. Tạo một tài khoản thường từ **Tạo tài khoản**, sau đó đăng nhập.
2. Đăng bất động sản; trạng thái mới là chờ duyệt.
3. Đăng xuất, đăng nhập admin, duyệt tin trong **Quản lý tin đăng**.
4. Mở tin công khai, gửi yêu cầu tư vấn và lưu/bỏ lưu tin; tài khoản chủ tin xem yêu cầu tại **Tổng quan** hoặc **Yêu cầu tư vấn**.
5. Thử tìm theo từ khóa, loại mua/thuê, phân loại và khoảng giá.
6. Thử cập nhật hồ sơ, ngôn ngữ, đổi mật khẩu, xem tin của tôi và danh sách đã lưu.
7. Thử chuyển VI/EN/JA trong menu ngôn ngữ. Lựa chọn thủ công được lưu theo phiên/cookie; ngôn ngữ tài khoản được dùng khi đăng nhập trên thiết bị chưa chọn ngôn ngữ.
8. Thử quản trị người dùng (không thể tự khóa admin đang đăng nhập) và truy cập trang admin bằng tài khoản thường để kiểm tra phân quyền.

## 7. SMTP đặt lại mật khẩu (production)

Điền các biến sau trong `.env`; không đưa file này lên web:

```dotenv
SMTP_HOST=smtp.example.com
SMTP_PORT=587
SMTP_ENCRYPTION=tls
SMTP_USERNAME=your-smtp-user
SMTP_PASSWORD=your-smtp-password
MAIL_FROM=no-reply@example.com
```

Chấp nhận `tls` (STARTTLS), `ssl` (TLS trực tiếp) hoặc `none` (chỉ dùng mạng nội bộ tin cậy). Reset token ngẫu nhiên 256-bit được lưu dạng SHA-256, hết hạn sau 60 phút, giới hạn tạo lại một lần/phút và bị xóa sau lần dùng thành công. Nếu không cấu hình SMTP, trang khôi phục chỉ hiện liên kết thử nghiệm khi chạy `APP_ENV=development` và truy cập từ máy local; các môi trường khác ghi tình trạng cấu hình vào log và không lộ token. Dùng HTTPS khi triển khai thật.

## 8. Cấu hình và lưu ý

- Tên database/user/password/URL có thể đặt qua `.env` hoặc biến môi trường; `.env` không cần package bổ sung.
- URL route sử dụng `index.php?page=...`, tránh yêu cầu cấu hình rewrite nâng cao; `.htaccess` bật rewrite cho URL dự phòng và chặn truy cập thư mục mã nguồn.
- Hình ảnh tin đăng hiện nhận **URL HTTPS** do thành viên cung cấp, không nhận upload. Ảnh lỗi sẽ ẩn và dùng nền dự phòng; cân nhắc tích hợp kho ảnh riêng sau này.
- Không có dữ liệu bất động sản giả trong DB; danh sách sẽ ở trạng thái rỗng đến khi người dùng đăng tin và admin duyệt.
- Nhật ký PHP ở `storage/logs/php-errors.log`; không bật `APP_ENV=development` trên máy chủ công khai.
- Khi triển khai thật: dùng HTTPS, tài khoản MySQL riêng với quyền tối thiểu, mật khẩu DB mạnh, backup DB, cấu hình SMTP và hạn chế truy cập `storage`.

## 9. Kiểm thử

Chạy kiểm tra không cần DB:

```powershell
C:\xampp\php\php.exe tests\run.php
Get-ChildItem -Recurse -Filter *.php | ForEach-Object { C:\xampp\php\php.exe -l $_.FullName }
node --check public\assets\js\main.js
```

Giao dịch DB, email SMTP và thao tác giao diện cần được kiểm tra trên XAMPP/browser cài đặt thực tế; không có tài khoản thử nghiệm mặc định. Xem phần bàn giao trong phản hồi để biết rõ phạm vi đã chạy.
