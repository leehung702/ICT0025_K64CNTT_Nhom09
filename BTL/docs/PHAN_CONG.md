# Phân công thành viên
Kết quả thực tế và minh chứng được ghi riêng trong [DONG_GOP.md](./DONG_GOP.md).

| Thành viên | Mô-đun phụ trách | Use case | Ca kiểm thử | Mã nguồn chính |
|---|---|---|---|---|
| Lê Tiến Hùng (nhóm trưởng) | Đăng nhập, phân quyền, bảo mật; cài đặt tài khoản quản trị | UC-01 | TC-01–TC-06 | `public/auth/login.php`, `app/models/UserModel.php`, `app/bootstrap.php`, `app/controllers/SettingsController.php`, `public/admin/settings.php` |
| Lò Thị Huệ | Cổng sinh viên, đăng ký học phần | UC-06, UC-07 | TC-24–TC-29 | `app/controllers/StudentPortalController.php`, `app/models/StudentPortalModel.php`, `app/controllers/RegistrationController.php`, `app/views/student/portal.php`, `app/views/registration/index.php` |
| Sư Li Ta Phim Ma Vòng | Quản lý điểm, tính điểm và thống kê | UC-04, UC-08 | TC-16–TC-23 | `app/controllers/GradeController.php`, `app/models/GradeModel.php`, `app/views/grade/index.php`, `public/admin/grades.php` |
| Bua Văn Văn Lò Khăm | Sinh viên, lớp; nhập/xuất dữ liệu CSV | UC-02, UC-03 | TC-07–TC-09, TC-12–TC-15 | `app/controllers/CrudController.php` (sinh viên), `app/controllers/ClassController.php`, `app/models/StudentModel.php`, `app/models/ClassModel.php`, `public/admin/students.php`, `public/admin/classes.php`, `public/assets/js/student-import.js` |
| Sồm Mai Đao Thạ Kun | Học phần, thời khóa biểu và thùng rác | UC-05 | TC-10–TC-11, TC-30–TC-32 | `app/models/SubjectModel.php`, `app/controllers/CrudController.php` (học phần/thùng rác), `app/models/StudentPortalModel.php` (lịch), `app/views/crud/subjects.php`, `app/views/crud/trash.php` |

## Nguyên tắc phối hợp

- Mỗi thành viên chịu trách nhiệm hiểu luồng dữ liệu, quy tắc nghiệp vụ và cách kiểm chứng trong phạm vi được giao; phối hợp khi thay đổi dùng chung như xác thực, phân quyền hoặc schema.
- Mã kiểm thử được chi tiết hóa trong [TEST-PLAN.md](./TEST-PLAN.md). Ghi kết quả thực chạy, môi trường và lỗi phát hiện vào [DONG_GOP.md](./DONG_GOP.md); không đánh dấu đạt nếu chưa chạy.
- Nếu phạm vi thực tế thay đổi, cập nhật bảng này và ghi lý do. Không gán công việc hoặc kết quả cho thành viên khác khi chưa được họ xác nhận.

