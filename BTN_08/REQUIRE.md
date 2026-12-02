# REQUIRE trong PHP

## Mục đích

`require` dùng để chèn nội dung tệp khác vào tệp hiện tại.

- Nếu không tìm thấy tệp, phát cảnh báo (warning) và mã tiếp tục chạy.

## REQUIRE_ONCE

`require_once` có hành vi như `require`, nhưng đảm bảo tệp chỉ được chèn MỘT lần dù bị gọi nhiều chỗ, quan trọng khi định nghĩa hàm/lớp để tránh lỗi "đã được khai báo trước".

## Ví dụ trong dự án

Các trang vào hệ thống nạp bootstrap và controller bắt buộc:

```php
require_once __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/controllers/GradeController.php';
```

Router nạp trang PHP đã xác định:

```php
require_once $file;
```

Controller nạp view cần thiết để hiển thị kết quả:

```php
require __DIR__ . '/../views/grade/index.php';
```

## Khi nào nên dùng

- Dùng `require` khi tệp phải tồn tại để xử lý hiện tại hoàn tất.
- Dùng `require_once` cho bootstrap, cấu hình, lớp hoặc thành phần dùng chung có thể được gọi qua nhiều nhánh.
- Dùng đường dẫn rõ ràng như `__DIR__`; kiểm tra và giới hạn đường dẫn đầu vào trước khi router nạp tệp.

## So sánh nhanh

| Câu lệnh | Nạp lại tệp đã được nạp? | Khi thiếu tệp |
|---|---:|---|
| `require` | Có | Lỗi nghiêm trọng, request dừng |
| `require_once` | Không | Lỗi nghiêm trọng, request dừng |

## Tóm tắt

`require`/`require_once` dùng cho tệp bắt buộc; `include`/`include_once` dùng cho tệp có thể thiếu mà chương trình vẫn tiếp tục. Hậu tố `_once` giúp tránh thực thi tệp nhiều lần trong cùng một request.
