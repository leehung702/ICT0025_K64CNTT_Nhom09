# REQUIRE trong PHP

## Mục đích

`require` dùng để chèn và thực thi nội dung của một tệp PHP tại vị trí câu lệnh được gọi. Dùng nó cho thành phần bắt buộc để ứng dụng hoạt động đúng, chẳng hạn trang được router chọn để chạy hoặc view mà controller cần hiển thị.

Nếu không tìm thấy tệp, PHP phát lỗi nghiêm trọng (`Error`) và dừng request. Đây là hành vi phù hợp khi tiếp tục chạy sẽ dẫn đến trang thiếu chức năng hoặc sai dữ liệu.

## REQUIRE_ONCE

`require_once` có hành vi như `require`, đồng thời PHP chỉ nạp cùng một tệp một lần trong một request. Nó thường được dùng cho cấu hình, bootstrap, model và controller để tránh nạp trùng, khai báo lại lớp/hàm hoặc khởi tạo cấu hình nhiều lần.

## Ví dụ trong dự án

Các trang vào hệ thống trong `public/` nạp bootstrap và controller từ thư mục ứng dụng:

```php
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
require_once dirname(__DIR__, 2) . '/app/controllers/GradeController.php';
```

Controller nạp view cần thiết để hiển thị kết quả:

```php
require __DIR__ . '/../views/grade/index.php';
```

Ví dụ này nằm trong `app/controllers/GradeController.php`, nạp view tương ứng
từ `app/views/grade/index.php`.

## Khi nào nên dùng

- Dùng `require` khi tệp phải tồn tại để xử lý hiện tại hoàn tất.
- Dùng `require_once` cho bootstrap, cấu hình, lớp hoặc thành phần dùng chung có thể được gọi qua nhiều nhánh.
- Dùng đường dẫn rõ ràng như `__DIR__`; giữ mã xử lý trong `app/` và điểm vào web trong `public/`.

## So sánh nhanh

| Câu lệnh | Nạp lại tệp đã được nạp? | Khi thiếu tệp |
|---|---:|---|
| `require` | Có | Lỗi nghiêm trọng, request dừng |
| `require_once` | Không | Lỗi nghiêm trọng, request dừng |

## Tóm tắt

`require`/`require_once` dùng cho tệp bắt buộc; `include`/`include_once` dùng cho tệp có thể thiếu mà chương trình vẫn tiếp tục. Hậu tố `_once` giúp tránh thực thi tệp nhiều lần trong cùng một request.
