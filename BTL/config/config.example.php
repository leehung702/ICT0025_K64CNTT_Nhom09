<?php
declare(strict_types=1);

/*
 * Sao chép thành config/config.php rồi điền thông tin do hosting cấp.
 * Không dùng tài khoản root hoặc mật khẩu rỗng trên hosting.
 */
$dbHost = getenv('DB_HOST') ?: '127.0.0.1';
$dbPort = getenv('DB_PORT') ?: '3306';
$dbName = getenv('DB_NAME') ?: '';
$dbUser = getenv('DB_USER') ?: '';
$dbPass = getenv('DB_PASS') ?: '';

if ($dbName === '' || $dbUser === '') {
    throw new RuntimeException('Chưa cấu hình cơ sở dữ liệu. Hãy sao chép config/config.example.php thành config/config.php và điền DB_HOST, DB_NAME, DB_USER, DB_PASS.');
}

if (!extension_loaded('pdo_mysql')) {
    throw new RuntimeException('Hosting chưa bật extension pdo_mysql. Hãy bật extension này trong PHP Selector hoặc liên hệ nhà cung cấp hosting.');
}

$dsn = "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4";

$pdo = new PDO($dsn, $dbUser, $dbPass, [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,   // lỗi SQL -> ngoại lệ
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,                    // prepared statement thật
    PDO::MYSQL_ATTR_FOUND_ROWS   => true,
]);
