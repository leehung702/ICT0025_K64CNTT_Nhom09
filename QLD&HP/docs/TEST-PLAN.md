# Kế hoạch kiểm thử

| Nhóm | Ca kiểm thử | Kết quả mong đợi |
|---|---|---|
| Đăng nhập | Sai mật khẩu, đúng mật khẩu, sai vai trò | Từ chối hoặc vào đúng cổng |
| Phân quyền | Sinh viên mở trang quản trị, quản trị mở cổng sinh viên | Bị chặn phía máy chủ |
| Sinh viên | Đăng ký, hủy khi chờ duyệt, đổi mật khẩu lần đầu | Trạng thái và thông báo đúng |
| Đăng ký | Đăng ký trùng học phần | Bị từ chối |
| Lịch | Trùng phòng, tiết hoặc giảng viên | Hiện lỗi, không lưu |
| Điểm | Điểm âm, >10, thiếu một thành phần, bản ghi trùng | Bị báo lỗi |
| CRUD | Thêm, sửa, xóa, khôi phục | Dữ liệu thay đổi đúng |
| CSV | File mẫu, sai cột, mã SV trùng, lớp không tồn tại | Báo lỗi; lỗi thì rollback toàn bộ |
| CSRF | POST không có hoặc sai token | Bị từ chối |
| Giao diện | Desktop, mobile, sidebar, bảng dài | Không vỡ bố cục |

## Lệnh kiểm tra cú pháp

PowerShell: $php = 'C:\xampp\php\php.exe'; rg --files -g '*.php' | % { & $php -l $_ }
