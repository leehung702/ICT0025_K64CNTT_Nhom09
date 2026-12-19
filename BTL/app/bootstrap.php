<?php
declare(strict_types=1);

// Thiết lập cookie phiên trước khi khởi động session: không cho JavaScript đọc
// cookie, hạn chế gửi cookie qua request liên trang và bật Secure khi chạy HTTPS.
if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}
try {
    require_once is_file(__DIR__ . '/../config/config.php')
        ? __DIR__ . '/../config/config.php'
        : __DIR__ . '/../config/config.example.php';
} catch (Throwable $e) {
    error_log('[QLD&HP] Bootstrap failed: ' . get_class($e) . ': ' . $e->getMessage());
    http_response_code(500);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><html lang="vi"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>Chưa thể khởi động ứng dụng</title><body style="font:16px/1.6 system-ui,sans-serif;max-width:760px;margin:48px auto;padding:0 20px;color:#243247">'
        . '<h1>Chưa thể khởi động ứng dụng</h1><p>Hãy kiểm tra cấu hình hosting:</p><ol>'
        . '<li>Chọn PHP phiên bản 8.1 trở lên và bật extension <code>pdo_mysql</code>.</li>'
        . '<li>Sao chép <code>config/config.example.php</code> thành <code>config/config.php</code>; điền đúng host, tên database, username và password do hosting cấp.</li>'
        . '<li>Trong phpMyAdmin, chọn database đó và import <code>database/schema.sql</code>.</li>'
        . '</ol><p>Nếu vẫn lỗi, xem PHP error log trong bảng điều khiển hosting. Chi tiết lỗi không được hiển thị công khai.</p>'
        . '</body></html>';
    exit;
}

function app_url(string $path = ''): string
{
    $path = ltrim($path, '/');
    $parts = explode('?', $path, 2);
    $legacyRoutes = [
        'index.php' => 'admin/grades.php',
        'class.php' => 'admin/classes.php',
        'student.php' => 'admin/students.php',
        'subject.php' => 'admin/subjects.php',
        'trash.php' => 'admin/trash.php',
        'settings.php' => 'admin/settings.php',
        'registration.php' => 'admin/registrations.php',
        'student-portal.php' => 'student/portal.php',
        'login.php' => 'auth/login.php',
        'logout.php' => 'auth/logout.php',
    ];
    if (isset($legacyRoutes[$parts[0]])) {
        $parts[0] = $legacyRoutes[$parts[0]];
        $path = implode('?', $parts);
    }

    $scriptName = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
    // Khi đặt toàn bộ mã nguồn tại document root, Apache có thể rewrite nội bộ
    // sang /public/*. URL bên ngoài vẫn phải bỏ tiền tố /public này.
    $publicPosition = strpos($scriptName, '/public/');
    if ($publicPosition !== false) {
        $requestPath = parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH) ?: '';
        // Giữ /public khi trình duyệt truy cập thư mục này trực tiếp; chỉ bỏ
        // tiền tố khi public là thư mục vật lý được rewrite nội bộ bởi Apache.
        $base = strpos($requestPath, '/public/') !== false
            ? substr($scriptName, 0, $publicPosition + strlen('/public'))
            : substr($scriptName, 0, $publicPosition);
    } else {
        $scriptDirectory = dirname($scriptName);
        $publicSection = basename($scriptDirectory);
        $base = in_array($publicSection, ['admin', 'auth', 'student', 'api'], true)
            ? dirname($scriptDirectory)
            : $scriptDirectory;
    }
    $base = $base === DIRECTORY_SEPARATOR ? '' : rtrim($base, '/\\');

    return $base . '/' . $path;
}

function app_destroy_session(): void
{
    $_SESSION = [];
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return;
    }

    if (ini_get('session.use_cookies')) {
        $cookie = session_get_cookie_params();
        $options = [
            'expires' => time() - 42000,
            'path' => $cookie['path'],
            'domain' => $cookie['domain'],
            'secure' => $cookie['secure'],
            'httponly' => $cookie['httponly'],
        ];
        if (isset($cookie['samesite'])) {
            $options['samesite'] = $cookie['samesite'];
        }
        setcookie(session_name(), '', $options);
    }

    session_destroy();
}

function app_require_login_relative(string $login = 'login.php'): void {
    if (empty($_SESSION['dang_nhap']) || $_SESSION['dang_nhap'] !== true) { app_redirect($login); }
    if (($_SESSION['vai_tro'] ?? '') !== 'admin') {
        // Không chuyển phiên sinh viên sang cổng sinh viên khi truy cập nhầm trang quản trị.
        // Kết thúc phiên hiện tại để tránh dùng nhầm quyền hoặc bị kẹt vòng chuyển hướng.
        app_destroy_session();
        app_redirect($login);
    }
}
function app_require_login(): void { app_require_login_relative('login.php'); }
function app_require_student(): void {
    if (empty($_SESSION['dang_nhap']) || $_SESSION['dang_nhap'] !== true) { app_redirect('login.php'); }
    if (($_SESSION['vai_tro'] ?? '') !== 'student' || app_doc_id($_SESSION['student_id'] ?? null) === null) { app_redirect('index.php'); }
}
function app_e(mixed $value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function app_csrf_token(): string { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16)); return $_SESSION['csrf']; }
function app_csrf_ok(array $input): bool { $token=(string)($input['csrf']??($_SERVER['HTTP_X_CSRF_TOKEN']??'')); return $token!=='' && !empty($_SESSION['csrf']) && hash_equals((string)$_SESSION['csrf'],$token); }
function app_flash_set(string $type,string $message):void { $_SESSION['flash']=['loai'=>$type,'noi_dung'=>$message]; }
function app_flash_get():?array { $f=$_SESSION['flash']??null; unset($_SESSION['flash']); return is_array($f)?$f:null; }
function app_redirect(string $url):never { header('Location: '.app_url($url)); exit; }
function app_doc_id(mixed $value):?int { $id=filter_var($value,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]); return $id===false?null:(int)$id; }
function app_like_escape(string $value):string { return str_replace(['!','%','_'],['!!','!%','!_'],$value); }
