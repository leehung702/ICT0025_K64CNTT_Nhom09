# INCLUDE trong PHP

## Mục đích

`include` dùng để chèn nội dung tệp khác vào tệp hiện tại.

- Nếu không tìm thấy tệp, phát cảnh báo (warning) và mã tiếp tục chạy.

## INCLUDE_ONCE

`include_once` có hành vi như `include`, nhưng đảm bảo tệp chỉ được chèn MỘT lần dù bị gọi nhiều chỗ, quan trọng khi định nghĩa hàm/lớp để tránh lỗi "đã được khai báo trước".

## Ví dụ trong dự án

Sidebar dùng chung được nạp bằng `include_once` trong các trang giao diện:

```php
include_once __DIR__ . '/../partials/sidebar.php';
```

Đây là thành phần giao diện dùng lại; việc nạp một lần giúp tránh hiển thị sidebar lặp nếu cùng một view được gọi nhiều lần.

## Khi nào nên dùng

- Dùng `include` hoặc `include_once` cho thành phần không bắt buộc và có phương án xử lý khi thiếu.
- Dùng `include_once` cho partial hoặc thành phần có thể được nạp từ nhiều nơi trong cùng request.
- Dùng đường dẫn rõ ràng như `__DIR__` để tránh phụ thuộc vào thư mục làm việc hiện tại.

## So sánh nhanh

| Câu lệnh | Nạp lại tệp đã được nạp? | Khi thiếu tệp |
|---|---:|---|
| `include` | Có | Cảnh báo, chương trình tiếp tục |
| `include_once` | Không | Cảnh báo, chương trình tiếp tục |
