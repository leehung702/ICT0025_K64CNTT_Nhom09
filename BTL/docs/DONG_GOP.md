# Nhật ký đóng góp thành viên


## Ghi nhận theo thành viên

### Lê Tiến Hùng (nhóm trưởng) — UC-01, TC-01–TC-06

- Phạm vi phân công: đăng nhập, phân quyền, bảo mật và cài đặt tài khoản quản trị.
- Nội dung kỹ thuật cần trình bày khi xác nhận: cách trang đăng nhập phân luồng admin/sinh viên; cách `UserModel` xác minh mật khẩu, ghi nhận lần đăng nhập sai/khóa tạm thời; cách bootstrap bảo vệ session, phân quyền và CSRF. Mô tả cấu hình cài đặt quản trị nếu đã trực tiếp làm.
- Phần việc thực tế / giải thích được: Làm các chức năng đăng nhập, phân quyền và cài đặt tài khoản quản trị viên
- Tệp đã sửa: `public/auth/login.php, app/models/UserModel.php, app/bootstrap.php, app/controllers/SettingsController.php, public/admin/settings.php`
- Minh chứng (commit/PR/demo): `https://github.com/leehung702/ICT0025_K64CNTT_Nhom09/blob/main/BTL/app/models/UserModel.php`
- Kiểm chứng: ` TC đã chạy TC-01–TC-06, kết quả cụ thể trong` [TEST-PLAN.md](./TEST-PLAN.md)
- Nguồn / hỗ trợ AI đã dùng: `claude.ai`
- Thành viên xác nhận (họ tên, ngày): `Lò Thị Huệ`

### Lò Thị Huệ — UC-06, UC-07, TC-24–TC-29

- Phạm vi phân công: cổng sinh viên và đăng ký học phần.
- Nội dung kỹ thuật cần trình bày khi xác nhận: cách cổng sinh viên tải hồ sơ/kết quả/lịch theo sinh viên đang đăng nhập; cách đăng ký được kiểm tra trùng và lưu trạng thái chờ duyệt; cách quản trị duyệt/từ chối và sinh viên hủy đăng ký theo trạng thái.
- Phần việc thực tế / giải thích được: Đăng ký học phần (kiểm tra đầu vào, lưu Cho_duyet); hủy đăng ký học phần chỉ khi còn trạng thái chờ duyệt; cổng sinh viên xem kết quả, hồ sơ và đổi mật khẩu theo sinh viên đang đăng nhập; kiểm thử cổng sinh viên trong báo cáo.
- Tệp đã sửa: `app/controllers/StudentPortalController.php, app/models/StudentPortalModel.php, app/controllers/RegistrationController.php, app/views/student/portal.php, app/views/registration/index.php`
- Minh chứng (commit/PR/demo): `https://github.com/leehung702/ICT0025_K64CNTT_Nhom09/blob/main/BTL/app/models/StudentPortalModel.php`
- Kiểm chứng: `Bảng 4.4 báo cáo ghi TC-24–TC-29 “Đạt” (đăng ký, đăng ký trùng, hủy, duyệt/từ chối, xem kết quả, thời khóa biểu); kết quả cụ thể trong [TEST-PLAN.md](./TEST-PLAN.md)
- Nguồn / hỗ trợ AI đã dùng: `claude.ai`
- Thành viên xác nhận (họ tên, ngày): `Lê Tiến Hùng`

### Sụ Li Ta Phim Ma Vông — UC-04, UC-08, TC-16–TC-23

- Phạm vi phân công: quản lý điểm, tính điểm và thống kê.
- Nội dung kỹ thuật cần trình bày khi xác nhận: kiểm tra điểm thành phần trong khoảng 0–10; công thức tổng kết `0.4 × điểm quá trình + 0.6 × điểm thi`; ngưỡng xếp loại; quy tắc không sửa/xóa điểm đã khóa; cách lọc và tính thống kê.
- Phần việc thực tế / giải thích được: `Bài cá nhân quản lý điểm (bảng `diem`): xem danh sách (JOIN `sinhvien`, `hocphan`), thêm, sửa, xóa (POST, có xác nhận), khóa điểm. Mỗi điểm thành phần phải là số trong 0–10, tối đa 2 chữ số thập phân; chỉ nhập một ô thì báo lỗi, để trống cả hai thì lưu `Chua_nhap`. Công thức `diem_tk = 0.4 × diem_qt + 0.6 × diem_thi`, làm tròn 2 chữ số. Xếp loại: A ≥ 8.5; B ≥ 7.0; C ≥ 5.5; D ≥ 4.0; F < 4.0. Trạng thái `Chua_nhap` → `Da_nhap` → `Da_khoa`; điểm `Da_khoa` không sửa được (trang sửa trả 403) và không xóa được (câu xóa có điều kiện `trang_thai <> 'Da_khoa'`). Chức năng lọc và thống kê chưa có trong bài cá nhân.`
- Tệp đã sửa: `BTCN/helpers.php` (`doc_diem`, `tinh_diem_tk`, `hien_diem`), `BTCN/index.php` (cột Tín chỉ), `BTCN/README.md`
- Minh chứng (commit/PR/demo): `https://github.com/leehung702/ICT0025_K64CNTT_Nhom09/blob/main/BTL/app/models/StudentPortalModel.php`
- Kiểm chứng: `17 ca bản đầu do công cụ AI chạy tự động (PHP 8.3, MariaDB 10.11) và 6 ca B1–B6 em chạy trên XAMPP (PHP 8.4.27). Dữ liệu biên: điểm -1 và 11 bị từ chối; 10 và 10 được chấp nhận (TK 10.00, A); 7.123 bị từ chối, 7.25 được chấp nhận; xếp loại tại các mốc 8.5 → A, 8.4 → B, 7.0 → B, 6.9 → C, 5.5 → C, 5.4 → D, 4.0 → D, 3.9 → F (AI chạy tự động). Chưa thử điểm 0 và chưa đối chiếu từng ca với mã TC-16–TC-23 của nhóm. Lỗi còn lại: bài cá nhân chưa có lọc và thống kê; chưa khớp hoàn toàn khung CSDL chung của nhóm (cột `hoc_ky`, `nam_hoc`, `deleted_at`).`
- Nguồn / hỗ trợ AI đã dùng: `claude.ai`
- Thành viên xác nhận (họ tên, ngày): `Bua Văn Văn Lo Khăm`

### Bua Văn Văn Lo Khăm — UC-02, UC-03, TC-07–TC-09, TC-12–TC-15

- Phạm vi phân công: quản lý sinh viên/lớp và nhập/xuất CSV.
- Nội dung kỹ thuật cần trình bày khi xác nhận: quan hệ sinh viên-lớp và cách kiểm tra mã duy nhất; quy trình đọc, xác thực dữ liệu nhập; cách hệ thống xử lý dòng lỗi, trùng mã, lớp không tồn tại và kết quả xuất CSV.
- Phần việc thực tế / giải thích được: `Thực hiện chức năng thêm, sửa, xóa sinh viên và lớp; nhập danh sách sinh viên từ CSV và xuất CSV/Excel`
- Tệp đã sửa: `CrudController.php, ClassController.php, `
- Minh chứng (commit/PR/demo): `https://github.com/leehung702/ICT0025_K64CNTT_Nhom09/tree/main/BTL`
- Kiểm chứng: `https://github.com/leehung702/ICT0025_K64CNTT_Nhom09/tree/main/BTL`
- Nguồn / hỗ trợ AI đã dùng: `ChatGPT hỗ trợ giải thích và rà soát mã nguồn.`
- Thành viên xác nhận (họ tên, ngày): ` Sổm Mai Đao Thạ Kun`

### Sổm Mai Đao Thạ Kun — UC-05, TC-10–TC-11, TC-30–TC-32

- Phạm vi phân công: quản lý học phần, thời khóa biểu và thùng rác.
- Nội dung kỹ thuật cần trình bày khi xác nhận: kiểm tra dữ liệu học phần; cách phát hiện lịch trùng tiết theo phòng/giảng viên và rollback khi xung đột; khác biệt giữa xóa mềm, khôi phục và xóa vĩnh viễn có kiểm tra dữ liệu tham chiếu.
- Phần việc thực tế / giải thích được: `Làm các chức năng quản lý học phần, quản lý thời khóa biểu, kiểm tra trùng lịch học và quản lý dữ liệu đã xóa thông qua thùng rác; hỗ trợ khôi phục hoặc xóa vĩnh viễn dữ liệu theo yêu cầu.`
- Tệp đã sửa: `BTL/app/controllers/ (các controller quản lý học phần, thời khóa biểu và thùng rác); BTL/app/models/ (các model xử lý dữ liệu liên quan); BTL/public/ (các giao diện chức năng tương ứng).`
- Minh chứng (commit/PR/demo): `https://github.com/leehung702/ICT0025_K64CNTT_Nhom09/blob/main/BTL/app/models/StudentPortalModel.php`
- Kiểm chứng: `Đã thực hiện kiểm thử TC-10–TC-11, TC-30–TC-32 liên quan đến quản lý học phần, kiểm tra trùng lịch, xử lý xung đột, xóa mềm, khôi phục và xóa vĩnh viễn. Kết quả cụ thể được ghi nhận trong` [TEST-PLAN.md](./TEST-PLAN.md)
- Nguồn / hỗ trợ AI đã dùng: `[claude.ai”]`
- Thành viên xác nhận (họ tên, ngày): `Sụ Li Ta Phim Ma Vông`

## Xác nhận của nhóm

- Nhóm trưởng đã đối chiếu phân công, nội dung đóng góp và minh chứng: `Sổm Mai Đao Thạ Kun,Bua Văn Văn Lò Khăm, Sụ Li Ta Phim Ma Vông, Lò Thị Huệ` ngày `10/12/2026`
- Các ca chưa chạy hoặc không đạt và cách xử lý: `[ghi rõ; không xóa kết quả không đạt]`
- Thành viên xác nhận rằng phần việc được ghi đúng với đóng góp thực tế: `[liệt kê xác nhận hoặc liên kết biên bản]`

Không ghi thông tin cá nhân thật của sinh viên, mật khẩu, khóa bí mật hoặc cấu hình môi trường vào tài liệu/minh chứng. Dùng dữ liệu giả khi chụp ảnh và trình diễn.
