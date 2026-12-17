# INCLUDE trong PHP

## Mục đích

`include` dùng để chèn và thực thi nội dung của một tệp PHP tại vị trí câu lệnh được gọi. Nó phù hợp với thành phần bổ trợ mà ứng dụng vẫn có thể tiếp tục nếu tệp không được nạp.

Nếu không tìm thấy tệp, PHP phát cảnh báo (`E_WARNING`) nhưng tiếp tục chạy chương trình. Vì vậy, cần kiểm tra đường dẫn và không dùng `include` cho thành phần bắt buộc để ứng dụng hoạt động.

## INCLUDE_ONCE

`include_once` có hành vi như `include`, nhưng PHP chỉ nạp cùng một tệp một lần trong một request. Nếu tệp đã được nạp trước đó, câu lệnh tiếp theo không thực thi tệp lần nữa. Điều này giúp tránh lặp giao diện hoặc khai báo trùng.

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
