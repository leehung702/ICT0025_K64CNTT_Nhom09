# Cấu trúc dự án

## Thư mục chính

| Thư mục | Chức năng |
| --- | --- |
| `public/` | Phần web được phép truy cập từ trình duyệt: các trang quản trị, đăng nhập, cổng sinh viên, API và tài nguyên tĩnh. |
| `app/controllers/` | Nhận yêu cầu, điều phối nghiệp vụ và chọn view. |
| `app/models/` | Truy vấn và cập nhật dữ liệu. |
| `app/views/` | Giao diện HTML được controller hiển thị. |
| `app/bootstrap.php` | Khởi tạo session/cấu hình, cung cấp PDO và các hàm dùng chung như phân quyền, CSRF, URL và escape HTML. |
| `config/` | Cấu hình kết nối cơ sở dữ liệu; không đặt trong thư mục web công khai. |
| `database/` | Lược đồ và tập lệnh khởi tạo cơ sở dữ liệu. |
| `storage/samples/` | Dữ liệu mẫu để thử nghiệm hoặc nhập thử. |
| `docs/` | Tài liệu thiết kế, yêu cầu và hướng dẫn. |
| `tools/` | Công cụ hỗ trợ phát triển và kiểm tra. |
| `vendor/` | Thư viện PHP do Composer quản lý, gồm parser XLS/XLSX. |

## Trang web

- `public/admin/`: quản lý điểm, sinh viên, lớp, học phần, đăng ký, thùng rác và cài đặt.
- `public/auth/`: đăng nhập và đăng xuất.
- `public/student/`: cổng sinh viên.
- `public/api/`: API JSON.
- `public/assets/`: CSS, JavaScript, hình ảnh và biểu mẫu tải về.
- `public/index.php` và `public/router.php`: điểm vào/định tuyến web.

## Luồng xử lý

Trang trong `public/` nạp `app/bootstrap.php`, kiểm tra phiên và quyền, sau đó gọi controller. Controller điều phối nghiệp vụ và dùng model để truy cập MySQL qua PDO; dữ liệu được đưa vào view trong `app/views/`. Cấu hình thực tế lấy từ `config/config.php` hoặc biến môi trường; không đưa thông tin bí mật vào mã nguồn.

## Chạy trên XAMPP

1. Sao chép `config/config.example.php` thành `config/config.php` và điền thông tin MySQL.
2. Tạo cơ sở dữ liệu MySQL trống, chọn database đó trong phpMyAdmin rồi import `database/schema.sql`.
3. Với thư mục dự án là `C:\xampp\htdocs\QLD&HP`, mở `http://localhost/QLD%26HP/public/` (hoặc đổi tên thư mục thành tên không có ký tự đặc biệt).
4. Khi triển khai, nên đặt document root của Apache trực tiếp vào thư mục `public/`. Nếu hosting chỉ cho dùng thư mục gốc dự án, cấu hình rewrite của máy chủ chuyển yêu cầu vào `public/`; cần bảo đảm các thư mục riêng không thể truy cập công khai.
5. Xem [hướng dẫn triển khai hosting](./DEPLOYMENT.md) để cấu hình PHP và MySQL.

Các URL mới có dạng `/public/admin/...`, `/public/auth/...`, `/public/student/...` và `/public/api/`.
