<?php
declare(strict_types=1);

// IIS hosting thường bỏ qua .htaccess. Nếu DocumentRoot đang trỏ vào thư mục
// dự án thay vì public/, chuyển trình duyệt tới điểm vào web công khai.
header('Location: public/', true, 302);
exit;
