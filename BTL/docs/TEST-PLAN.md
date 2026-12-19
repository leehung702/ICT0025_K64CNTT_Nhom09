# Kế hoạch kiểm thử

Mã TC bên dưới khớp với phạm vi trong [PHAN_CONG.md](./PHAN_CONG.md). Thực hiện trên môi trường thử nghiệm, dùng dữ liệu giả và ghi **kết quả thực tế** trong [DONG_GOP.md](./DONG_GOP.md). “Chưa chạy” không đồng nghĩa với đạt.

| Mã TC | Nội dung | Kết quả mong đợi | Kết quả thực tế |
|---|---|---|---|
| TC-01 | Đăng nhập admin bằng thông tin hợp lệ | Tạo phiên admin và chuyển đến trang quản trị | Chưa chạy |
| TC-02 | Đăng nhập sinh viên bằng thông tin hợp lệ | Tạo phiên sinh viên và chuyển đến cổng sinh viên | Chưa chạy |
| TC-03 | Sai mật khẩu/tên đăng nhập | Từ chối, không tạo phiên | Chưa chạy |
| TC-04 | Sinh viên truy cập trực tiếp trang quản trị | Bị chặn phía máy chủ | Chưa chạy |
| TC-05 | POST đăng nhập thiếu/sai CSRF token | Từ chối yêu cầu | Chưa chạy |
| TC-06 | Thử đăng nhập sai quá giới hạn | Khóa tạm thời theo chính sách; đăng nhập đúng sau khi hết khóa hoạt động bình thường | Chưa chạy |
| TC-07 | Thêm, sửa và tìm sinh viên; kiểm tra mã sinh viên trùng | Dữ liệu hợp lệ được lưu; mã trùng bị từ chối | Chưa chạy |
| TC-08 | Thêm/sửa lớp; xóa lớp đang có sinh viên | CRUD hợp lệ; không xóa lớp còn được tham chiếu | Chưa chạy |
| TC-09 | Nhập CSV hợp lệ có sinh viên thuộc lớp tồn tại | Các bản ghi hợp lệ được nhập và hiển thị đúng | Chưa chạy |
| TC-10 | Thêm/sửa học phần; nhập mã học phần trùng | Dữ liệu hợp lệ được lưu; mã trùng bị từ chối | Chưa chạy |
| TC-11 | Tạo/cập nhật lịch học phần trùng phòng hoặc giảng viên cùng thứ và tiết | Báo xung đột và rollback thay đổi; lịch cũ không bị ghi đè | Chưa chạy |
| TC-12 | Nhập CSV sai tiêu đề hoặc thiếu cột bắt buộc | Báo lỗi và không nhập dữ liệu | Chưa chạy |
| TC-13 | Nhập CSV có mã sinh viên trùng | Báo lỗi; không tạo bản ghi trùng | Chưa chạy |
| TC-14 | Nhập CSV có lớp không tồn tại | Báo lỗi; dữ liệu không hợp lệ không được lưu | Chưa chạy |
| TC-15 | Xuất và mở lại CSV UTF-8 bằng trình đọc bảng tính | Cột và ký tự tiếng Việt đọc được | Chưa chạy |
| TC-16 | Tạo điểm với giá trị trong khoảng 0–10 | Lưu điểm; tổng kết và xếp loại đúng quy tắc | Chưa chạy |
| TC-17 | Nhập điểm âm hoặc lớn hơn 10 | Báo lỗi, không lưu | Chưa chạy |
| TC-18 | Chỉ nhập một trong hai thành phần điểm | Báo yêu cầu nhập đủ cả hai hoặc để trống cả hai | Chưa chạy |
| TC-19 | Tạo bản ghi điểm trùng sinh viên/học phần/học kỳ/năm học | Báo trùng, không tạo bản ghi thứ hai | Chưa chạy |
| TC-20 | Sửa điểm hợp lệ và thay đổi học kỳ/năm học | Cập nhật đúng; không cho tạo bản ghi trùng | Chưa chạy |
| TC-21 | Khóa điểm đã nhập rồi thử sửa/xóa | Khóa thành công; thao tác sửa/xóa bị từ chối | Chưa chạy |
| TC-22 | Lọc danh sách điểm theo học phần/lớp/trạng thái | Kết quả và phân trang khớp bộ lọc | Chưa chạy |
| TC-23 | Xem thống kê khi có điểm và khi chưa có điểm | Giá trị thống kê chính xác; trường hợp không có dữ liệu không gây lỗi | Chưa chạy |
| TC-24 | Sinh viên xem kết quả học tập theo học kỳ/năm học | Chỉ hiển thị kết quả của tài khoản đó và bộ lọc đã chọn | Chưa chạy |
| TC-25 | Sinh viên xem thời khóa biểu | Lịch hiển thị đúng theo lớp, học kỳ và năm học | Chưa chạy |
| TC-26 | Sinh viên đăng ký một/nhiều học phần hợp lệ | Đăng ký được lưu đúng trạng thái và học kỳ/năm học | Chưa chạy |
| TC-27 | Đăng ký lặp học phần đã đăng ký | Không tạo bản ghi đăng ký trùng | Chưa chạy |
| TC-28 | Sinh viên hủy đăng ký đang chờ duyệt | Hủy thành công; đăng ký đã duyệt không bị hủy trái quy tắc | Chưa chạy |
| TC-29 | Quản trị duyệt/từ chối đăng ký và sinh viên đổi mật khẩu bắt buộc | Trạng thái, thông báo và quyền truy cập được cập nhật đúng | Chưa chạy |
| TC-30 | Cấu hình lịch học phần hợp lệ rồi xem thời khóa biểu của sinh viên đã đăng ký được duyệt | Lịch được lưu và chỉ hiển thị trong đúng lớp/học kỳ/năm học; sinh viên chỉ thấy lịch đăng ký đã duyệt | Chưa chạy |
| TC-31 | Chuyển bản ghi hỗ trợ xóa mềm vào thùng rác rồi khôi phục | Trạng thái xóa được cập nhật đúng; dữ liệu khôi phục xuất hiện lại | Chưa chạy |
| TC-32 | Xóa vĩnh viễn mục trong thùng rác có và không có dữ liệu tham chiếu | Chỉ xóa khi không còn dữ liệu liên quan; trường hợp còn tham chiếu bị từ chối | Chưa chạy |

## Điều kiện và ghi kết quả

- Ghi phiên bản PHP, MySQL/MariaDB, trình duyệt, cấu hình liên quan và dữ liệu thử giả.
- Sau khi chạy từng TC, thay “Chưa chạy” trong cột **Kết quả thực tế** bằng kết quả quan sát được (Đạt/Không đạt), ghi ngắn gọn đầu ra thực tế; nếu chưa thực hiện, giữ “Chưa chạy” và nêu lý do.
- Ghi bước tái hiện, ảnh/video hoặc log đã loại bỏ dữ liệu nhạy cảm, môi trường và mã commit được kiểm thử trong [DONG_GOP.md](./DONG_GOP.md).
- Kiểm tra giao diện desktop/điện thoại và CSRF ở các thao tác POST liên quan; ghi bổ sung kết quả trong đầu việc thành viên.
- Một số tính năng phụ thuộc cấu hình dữ liệu/môi trường. Nếu không có khả năng thực hiện, ghi “Chưa chạy” kèm lý do thay vì suy đoán kết quả.

## Kiểm tra cú pháp PHP trên Windows

Từ thư mục gốc dự án, chạy PowerShell:

```powershell
$php = 'C:\xampp\php\php.exe'
Get-ChildItem -Recurse -Filter *.php -File |
  ForEach-Object { & $php -l $_.FullName }
```

Lệnh trên kiểm tra cú pháp PHP, không thay thế kiểm thử chức năng với database.
