# Phân công và đóng góp thành viên

Điền tên thật của từng thành viên trước khi nộp. Không ghi nhận đóng góp nếu chưa được thành viên xác nhận.

| Thành viên | Phần việc thực hiện | Tệp/chức năng minh chứng | Cách kiểm chứng |
|---|---|---|---|
| Thành viên 1 | Thiết kế CSDL, khóa ngoại, dữ liệu giả | database/schema.sql, docs/database-erd.mmd | Import CSDL và kiểm tra quan hệ |
| Thành viên 2 | Quản lý sinh viên, lớp học, CSV | public/admin/students.php, app/controllers/CrudController.php | CRUD, nhập/xuất CSV, dữ liệu trùng |
| Thành viên 3 | Quản lý điểm và thống kê | public/admin/grades.php, app/controllers/GradeController.php, app/models/GradeModel.php | Nhập điểm đúng/sai, khóa điểm |
| Thành viên 4 | Cổng sinh viên, đăng ký, thời khóa biểu | public/student/portal.php, app/controllers/StudentPortalController.php | Đăng ký, hủy, duyệt và xem lịch |
| Thành viên 5 | Giao diện, bảo mật, kiểm thử và tài liệu | public/assets/css, app/bootstrap.php, docs | Responsive, CSRF, phân quyền |

Mỗi thành viên bổ sung tên, ngày hoàn thành, ảnh chụp hoặc mã commit tương ứng. Nhóm trưởng kiểm tra lại chức năng trên dữ liệu giả trước khi nộp.
