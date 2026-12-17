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
require_once is_file(__DIR__ . '/../config/config.php')
    ? __DIR__ . '/../config/config.php'
    : __DIR__ . '/../config/config.example.php';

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

    $base = dirname(dirname((string)($_SERVER['SCRIPT_NAME'] ?? '')));
    $base = $base === DIRECTORY_SEPARATOR ? '' : rtrim($base, '/\\');

    return $base . '/' . $path;
}

function app_require_login_relative(string $login = 'login.php'): void {
    if (empty($_SESSION['dang_nhap']) || $_SESSION['dang_nhap'] !== true) { app_redirect($login); }
    if (($_SESSION['vai_tro'] ?? '') !== 'admin') {
        // Không chuyển phiên sinh viên sang cổng sinh viên khi truy cập nhầm trang quản trị.
        // Kết thúc phiên hiện tại để tránh dùng nhầm quyền hoặc bị kẹt vòng chuyển hướng.
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $cookie = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $cookie['path'], $cookie['domain'], $cookie['secure'], $cookie['httponly']);
        }
        session_destroy();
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

try { $pdo->query('SELECT deleted_at FROM diem LIMIT 1'); } catch (PDOException $e) { try{$pdo->exec('ALTER TABLE diem ADD COLUMN deleted_at DATETIME NULL DEFAULT NULL');}catch(PDOException $i){} }
try { $pdo->query('SELECT deleted_at FROM sinhvien LIMIT 1'); } catch (PDOException $e) { try{$pdo->exec('ALTER TABLE sinhvien ADD COLUMN deleted_at DATETIME NULL DEFAULT NULL');}catch(PDOException $i){} }
try { $pdo->query('SELECT mat_khau FROM sinhvien LIMIT 1'); } catch (PDOException $e) { try{$pdo->exec('ALTER TABLE sinhvien ADD COLUMN mat_khau VARCHAR(255) NULL DEFAULT NULL');}catch(PDOException $i){} }
try { $pdo->query('SELECT must_change_password FROM sinhvien LIMIT 1'); } catch (PDOException $e) { try{$pdo->exec('ALTER TABLE sinhvien ADD COLUMN must_change_password TINYINT(1) NOT NULL DEFAULT 1');}catch(PDOException $i){} }
try { $pdo->query('SELECT dien_thoai FROM sinhvien LIMIT 1'); } catch (PDOException $e) { try{$pdo->exec('ALTER TABLE sinhvien ADD COLUMN dien_thoai VARCHAR(25) NULL DEFAULT NULL AFTER ngay_sinh');}catch(PDOException $i){} }
try { $pdo->query('SELECT deleted_at FROM hocphan LIMIT 1'); } catch (PDOException $e) { try{$pdo->exec('ALTER TABLE hocphan ADD COLUMN deleted_at DATETIME NULL DEFAULT NULL');}catch(PDOException $i){} }
try { $pdo->query('SELECT deleted_at FROM lop LIMIT 1'); } catch (PDOException $e) { try{$pdo->exec('ALTER TABLE lop ADD COLUMN deleted_at DATETIME NULL DEFAULT NULL');}catch(PDOException $i){} }
try { $pdo->query('SELECT hoc_ky, nam_hoc FROM diem LIMIT 1'); } catch (PDOException $e) { try{$pdo->exec("ALTER TABLE diem ADD COLUMN hoc_ky TINYINT UNSIGNED NOT NULL DEFAULT 1, ADD COLUMN nam_hoc VARCHAR(9) NOT NULL DEFAULT '2025-2026'");}catch(PDOException $i){} }
