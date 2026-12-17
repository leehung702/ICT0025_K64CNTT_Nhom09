# Cấu trúc dự án

## Thư mục chính

| Thư mục | Chức năng |
| --- | --- |
| `public/` | Phần web được phép truy cập từ trình duyệt: các trang quản trị, đăng nhập, cổng sinh viên, API và tài nguyên tĩnh. |
| `app/controllers/` | Nhận yêu cầu, điều phối nghiệp vụ và chọn view. |
| `app/models/` | Truy vấn và cập nhật dữ liệu. |
| `app/views/` | Giao diện HTML được controller hiển thị. |
| `app/support/` | Hàm hỗ trợ dùng chung hoặc còn được giữ để tương thích. |
| `config/` | Cấu hình kết nối cơ sở dữ liệu; không đặt trong thư mục web công khai. |
| `database/` | Lược đồ và tập lệnh khởi tạo cơ sở dữ liệu. |
| `storage/samples/` | Dữ liệu mẫu để thử nghiệm hoặc nhập thử. |
| `docs/` | Tài liệu thiết kế, yêu cầu và hướng dẫn. |
| `tools/` | Công cụ hỗ trợ phát triển và kiểm tra. |

## Trang web

- `public/admin/`: quản lý điểm, sinh viên, lớp, học phần, đăng ký, thùng rác và cài đặt.
- `public/auth/`: đăng nhập và đăng xuất.
- `public/student/`: cổng sinh viên.
- `public/api/`: API JSON.
- `public/assets/`: CSS, JavaScript, hình ảnh và biểu mẫu tải về.

## Chạy trên XAMPP

1. Sao chép `config/config.example.php` thành `config/config.php` và điền thông tin MySQL.
2. Tạo cơ sở dữ liệu từ `database/schema.sql`.
3. Với thư mục dự án là `C:\xampp\htdocs\src`, mở `http://localhost/src/public/`.
4. Khi triển khai, nên đặt document root của Apache trực tiếp vào thư mục `public/`. Tệp `.htaccess` ở thư mục dự án giới hạn truy cập web vào phần `public/`.

Các URL mới có dạng `/public/admin/...`, `/public/auth/...`, `/public/student/...` và `/public/api/`.
