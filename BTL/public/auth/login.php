<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
require_once dirname(__DIR__, 2) . '/app/models/UserModel.php';
require_once dirname(__DIR__, 2) . '/app/models/StudentModel.php';
$users = new UserModel($pdo);
$students = new StudentModel($pdo);

if (isset($_SESSION['dang_nhap']) && $_SESSION['dang_nhap'] === true) {
  app_redirect(($_SESSION['vai_tro'] ?? 'admin') === 'student' ? 'student/portal.php' : 'admin/grades.php');
}

function e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

if (empty($_SESSION['csrf_login'])) {
    $_SESSION['csrf_login'] = bin2hex(random_bytes(16));
}

$error = '';
$username = '';
$role = 'student';
$lockMessage = static function (int $seconds): string {
    $minutes = max(1, (int)ceil($seconds / 60));
    return 'Quá nhiều lần đăng nhập không thành công. Vui lòng thử lại sau '.$minutes.' phút.';
};
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string)($_POST['csrf'] ?? '');
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $role = (string)($_POST['role'] ?? 'student');

    if (!hash_equals($_SESSION['csrf_login'], $token)) {
        $error = 'Phiên đăng nhập không hợp lệ, vui lòng thử lại.';
    } elseif (!in_array($role, ['student', 'admin'], true)) {
        $error = 'Vui lòng chọn loại tài khoản hợp lệ.';
    } else {
        $ipAddress = (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        $lockRemaining = $users->loginLockRemaining($username, $ipAddress);
        if ($lockRemaining > 0) {
            $error = $lockMessage($lockRemaining);
        } elseif ($role === 'student') {
            $student = $students->authenticate($username, $password);
            if ($student !== null) {
                $users->clearLoginFailures($username, $ipAddress);
                session_regenerate_id(true);
                $_SESSION['dang_nhap'] = true;
                $_SESSION['vai_tro'] = 'student';
                $_SESSION['student_id'] = (int)$student['id'];
                $_SESSION['username'] = $student['ma_sv'];
                $_SESSION['ten_dang_nhap'] = $student['ho_ten'];
                $_SESSION['must_change_password'] = (int)($student['must_change_password'] ?? 0) === 1;
                unset($_SESSION['csrf_login']);
                app_redirect('student/portal.php');
            }
            $lockRemaining = $users->recordLoginFailure($username, $ipAddress);
            $error = $lockRemaining > 0
                ? $lockMessage($lockRemaining)
                : 'Mã sinh viên hoặc mật khẩu không đúng. Sinh viên mới dùng mã sinh viên ở cả hai ô.';
        } elseif ($users->verify($username, $password)) {
            $users->clearLoginFailures($username, $ipAddress);
            $profile = $users->profile($username);
            session_regenerate_id(true);
            $_SESSION['dang_nhap'] = true;
            $_SESSION['vai_tro'] = 'admin';
            $_SESSION['username'] = $username;
            $_SESSION['ten_dang_nhap'] = $profile['ho_ten'] ?? $username;
            unset($_SESSION['csrf_login']);
            app_redirect('admin/grades.php');
        } else {
            $lockRemaining = $users->recordLoginFailure($username, $ipAddress);
            $error = $lockRemaining > 0
                ? $lockMessage($lockRemaining)
                : 'Tên đăng nhập hoặc mật khẩu không đúng.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Đăng nhập - Quản lý Điểm</title>
  <link rel="stylesheet" href="<?= e(app_url('assets/css/style.css?v=20261208-login-role')) ?>">
  <script src="<?= e(app_url('assets/js/action-ui.js?v=20261126-login-submit')) ?>" defer></script>
</head>
<body class="login-page">
  <main class="login-card">
    <img class="login-logo" src="<?= e(app_url('assets/images/image-20200422095507-1.png?v=20261208-logo')) ?>" alt="Logo Trường Đại học Tây Bắc">
    <h1>Đăng nhập tài khoản</h1>

    <?php if ($error !== ''): ?>
      <div class="alert err" role="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" action="<?= e(app_url('auth/login.php')) ?>" class="login-form" autocomplete="off">
      <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf_login']) ?>">
      <label class="login-field" for="login-role">
        <span class="login-field-label">Loại tài khoản</span>
        <span class="login-control">
          <span class="login-control-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="10" cy="7" r="4"/><path d="M20 8v6m3-3h-6"/></svg></span>
          <select id="login-role" name="role" required>
            <option value="student" <?= $role === 'student' ? 'selected' : '' ?>>Sinh viên</option>
            <option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>Quản trị hệ thống</option>
          </select>
        </span>
      </label>
      <label class="login-field" for="login-username">
        <span class="login-field-label">Tên đăng nhập</span>
        <span class="login-control">
          <span class="login-control-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M5 21a7 7 0 0 1 14 0"/></svg></span>
          <input id="login-username" type="text" name="username" autocomplete="username" value="<?= e($username) ?>" required autofocus>
        </span>
      </label>
      <label class="login-field" for="login-password">
        <span class="login-field-label">Mật khẩu</span>
        <span class="login-control">
          <span class="login-control-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 1 1 8 0v3"/><path d="M12 14v3"/></svg></span>
          <input id="login-password" type="password" name="password" autocomplete="current-password" required>
        </span>
      </label>
      <button type="submit" class="btn primary login-button">Đăng nhập</button>
    </form>

  </main>
</body>
</html>
