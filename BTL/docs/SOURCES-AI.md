# Nguồn tham khảo, khai báo AI và kiểm chứng

## Nguồn tham khảo

- PHP Manual: [PDO](https://www.php.net/manual/en/book.pdo.php), [sessions](https://www.php.net/manual/en/book.session.php), [password hashing](https://www.php.net/manual/en/book.password.php), [file handling](https://www.php.net/manual/en/book.filesystem.php).
- MySQL Reference Manual: [InnoDB foreign keys](https://dev.mysql.com/doc/refman/8.0/en/innodb-foreign-key-constraints.html), [transactions](https://dev.mysql.com/doc/refman/8.0/en/innodb-autocommit-commit-rollback.html), [character sets](https://dev.mysql.com/doc/refman/8.0/en/charset.html).
- MDN Web Docs: [Fetch API](https://developer.mozilla.org/docs/Web/API/Fetch_API), [FormData](https://developer.mozilla.org/docs/Web/API/FormData), [HTML forms](https://developer.mozilla.org/docs/Learn/Forms).
- Tài liệu thư viện nhập bảng tính: [shuchkin/simplexls](https://github.com/shuchkin/simplexls) và [shuchkin/simplexlsx](https://github.com/shuchkin/simplexlsx); phiên bản sử dụng được khai báo trong `composer.json`/`composer.lock`.

## Hỗ trợ AI

AI được dùng hỗ trợ rà soát cấu trúc tài liệu, đối chiếu đường dẫn tài liệu với mã nguồn hiện có và đề xuất cách trình bày phân công/kiểm chứng. Nội dung tài liệu phải được nhóm đọc lại, đối chiếu trực tiếp với repository và xác nhận trước khi nộp. Không xem gợi ý AI là bằng chứng đã triển khai hoặc đã chạy kiểm thử.

Mỗi thành viên khai báo việc sử dụng AI cho phần việc của mình trong [DONG_GOP.md](./DONG_GOP.md): tên công cụ/mô hình và phiên bản nếu biết, mục đích, phần đầu ra được giữ/chỉnh sửa/bỏ, cách tự kiểm chứng. Nếu không sử dụng AI, ghi rõ “Không sử dụng”. Không đưa dữ liệu cá nhân, mật khẩu, khóa bí mật hoặc cấu hình riêng tư vào dịch vụ AI.

## Cách kiểm chứng

1. Đối chiếu mô tả và phân công với các tệp/luồng đang có trong repository; xác nhận thay đổi bằng lịch sử commit hoặc demo có thể lặp lại.
2. Chạy `php -l` với PHP 8.1+ trên các tệp PHP đã thay đổi.
3. Chạy ca phù hợp trong [TEST-PLAN.md](./TEST-PLAN.md) trên môi trường PHP/MySQL đã ghi nhận; lưu kết quả thật, không đánh dấu đạt nếu chưa chạy.
4. Kiểm tra quyền admin/sinh viên, CSRF và dữ liệu đúng/sai/rỗng/trùng theo từng chức năng.
5. Kiểm tra nhập CSV/XLS/XLSX bằng dữ liệu giả; xác minh dữ liệu sau thao tác và hành vi khi lỗi.
6. Kiểm tra giao diện ở desktop và viewport điện thoại; xác nhận kết quả trên ứng dụng, không chỉ dựa vào rà soát mã.

Toàn bộ dữ liệu trong bản demo/ảnh kiểm chứng phải là dữ liệu giả, không dùng dữ liệu cá nhân thật.
