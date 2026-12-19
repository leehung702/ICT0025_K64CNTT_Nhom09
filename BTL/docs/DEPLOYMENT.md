# Triển khai lên hosting PHP

## Yêu cầu

- PHP 8.1 trở lên (dự án dùng kiểu `mixed` và kiểu trả về `never`).
- Extension `pdo_mysql` được bật.
- Composer; chạy `composer install` tại thư mục dự án để cài parser XLS/XLSX khai báo trong `composer.json`.
- MySQL 5.7+/MariaDB tương thích, có quyền tạo bảng trong cơ sở dữ liệu ứng dụng.
- Login khóa cặp IP/tên đăng nhập 10 phút sau 5 lần thất bại liên tiếp; bảng giới hạn được khai báo trong `database/schema.sql`.
- Apache hỗ trợ `.htaccess` nếu hosting không trỏ thẳng DocumentRoot vào `public/`. Với IIS (như SmarterASP.NET), giữ `index.php` và `web.config` ở thư mục gốc dự án.

## Cách khuyến nghị: DocumentRoot trỏ vào `public/`

1. Tải mã nguồn ứng dụng lên hosting; giữ `app/`, `config/`, `database/`, `docs/`, `storage/`, `tools/` và `vendor/` ngoài thư mục public nếu cấu hình hosting cho phép.
2. Tốt nhất đặt DocumentRoot của domain vào thư mục `public/` của dự án. Nếu hosting IIS không cho đổi DocumentRoot, tải dự án lên thư mục gốc; `index.php` sẽ chuyển vào `public/`, còn `web.config` chặn truy cập các thư mục mã nguồn riêng. Trên Apache, `.htaccess` hỗ trợ cách cài ở thư mục gốc.
3. Tạo database MySQL và user trong bảng điều khiển hosting, cấp quyền cho user trên database. Tên database/user trên hosting thường có tiền tố tài khoản.
4. Trong phpMyAdmin, chọn database vừa tạo rồi import `database/schema.sql`.
5. Sao chép `config/config.example.php` thành `config/config.php`; điền host, database, username và password chính xác do hosting cấp. Có thể dùng biến môi trường `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` thay cho giá trị trong file.
6. Từ thư mục dự án, chạy `php tools/migrate.php` bằng PHP CLI. Chạy lại lệnh này sau khi nâng cấp phiên bản ứng dụng; đọc kết quả lệnh và sao lưu database trước khi chạy trên dữ liệu hiện có.
7. Tạo tài khoản quản trị đầu tiên trong bảng `nguoi_dung`, lưu mật khẩu dưới dạng hash được tạo bằng PHP `password_hash()`; ứng dụng không tự tạo tài khoản mặc định.
8. Mở domain. Nếu hiện thông báo thiếu cấu hình, kiểm tra `config/config.php`; nếu báo thiếu `pdo_mysql`, bật extension trong PHP Selector.

Nếu máy chủ vẫn trả HTTP 500, kiểm tra phiên bản PHP và PHP error log trong bảng điều khiển hosting. Bootstrap ghi lỗi khởi động vào error log nhưng không đưa thông tin kết nối database ra trình duyệt. Khi cập nhật mã, tải lại các tệp đã sửa lên hosting trước khi thử lại.

Không tải `config/config.php` lên Git hoặc đặt nó trong thư mục public. Không dùng tài khoản `root`/mật khẩu rỗng trên hosting. Giữ quyền ghi file cấu hình chỉ dành cho tài khoản quản trị hosting; ứng dụng không cần quyền ghi vào mã nguồn.

Với database đang có dữ liệu, sao lưu trước khi chạy `php tools/migrate.php`. Script tạo các bảng còn thiếu theo `database/schema.sql`, thêm các cột/index còn thiếu và chuyển dữ liệu hồ sơ quản trị cũ sang bảng hồ sơ tách riêng. Kiểm tra log và xác nhận ứng dụng hoạt động sau migration.

## Lưu ý

- Với cơ sở dữ liệu đã dùng phiên bản cũ, kiểm tra và đổi hoặc xóa tài khoản `admin` có mật khẩu mặc định `123456`.
- Nếu hosting chỉ hỗ trợ PHP cũ hơn 8.1, cần nâng phiên bản PHP; không nên tắt strict type để lách lỗi tương thích.
- Nếu dùng Nginx, `.htaccess` không được áp dụng: cần cấu hình DocumentRoot là `public/` trong cấu hình virtual host.
- Khi chạy trong thư mục con, truy cập URL tương ứng với thư mục public của dự án, ví dụ `https://example.com/ten-du-an/`.
