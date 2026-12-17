<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/UserModel.php';

final class SettingsController
{
    public function __construct(private PDO $db)
    {
    }

    public function index(): void
    {
        $users = new UserModel($this->db);
        $users->ensureDefaultAdmin();
        $errors = [];
        $username = (string)($_SESSION['username'] ?? 'admin');
        $profile = $users->profile($username);
        if ($profile === null) {
            app_flash_set('error', 'Không tìm thấy tài khoản đang đăng nhập. Vui lòng đăng nhập lại.');
            app_redirect('login.php');
        }
        $profileInput = [
            'ho_ten' => (string)$profile['ho_ten'],
            'ten_dang_nhap' => (string)$profile['ten_dang_nhap'],
            'so_dien_thoai' => (string)($profile['so_dien_thoai'] ?? ''),
            'email' => (string)($profile['email'] ?? ''),
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!app_csrf_ok($_POST)) {
                $errors[] = 'Phiên làm việc không hợp lệ, vui lòng thử lại.';
            } elseif (($_POST['action'] ?? '') === 'update_profile') {
                $profileInput = [
                    'ho_ten' => trim((string)($_POST['ho_ten'] ?? '')),
                    'ten_dang_nhap' => trim((string)($_POST['ten_dang_nhap'] ?? '')),
                    'so_dien_thoai' => trim((string)($_POST['so_dien_thoai'] ?? '')),
                    'email' => trim((string)($_POST['email'] ?? '')),
                ];

                if ($profileInput['ho_ten'] === '' || mb_strlen($profileInput['ho_ten']) > 120) {
                    $errors[] = 'Họ và tên là bắt buộc và không được vượt quá 120 ký tự.';
                }
                if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $profileInput['ten_dang_nhap'])) {
                    $errors[] = 'Tên đăng nhập phải có 3–50 ký tự, chỉ gồm chữ không dấu, số, dấu chấm, gạch dưới hoặc gạch ngang.';
                }
                if ($profileInput['so_dien_thoai'] !== ''
                    && (!preg_match('/^[+0-9(). -]{7,25}$/', $profileInput['so_dien_thoai'])
                        || preg_match_all('/[0-9]/', $profileInput['so_dien_thoai']) < 7)) {
                    $errors[] = 'Số điện thoại không hợp lệ.';
                }
                if ($profileInput['email'] !== ''
                    && (mb_strlen($profileInput['email']) > 255 || filter_var($profileInput['email'], FILTER_VALIDATE_EMAIL) === false)) {
                    $errors[] = 'Địa chỉ email không hợp lệ.';
                }

                if (!$errors) {
                    try {
                        $users->updateProfile($username, $profileInput);
                        $_SESSION['username'] = $profileInput['ten_dang_nhap'];
                        $_SESSION['ten_dang_nhap'] = $profileInput['ho_ten'];
                        app_flash_set('ok', 'Đã cập nhật thông tin cá nhân.');
                        app_redirect('settings.php');
                    } catch (PDOException $exception) {
                        if (($exception->errorInfo[0] ?? '') !== '23000') {
                            throw $exception;
                        }
                        $errors[] = 'Tên đăng nhập này đã được sử dụng.';
                    }
                }
            } else {
                $current = (string)($_POST['current_password'] ?? '');
                $new = (string)($_POST['new_password'] ?? '');
                $confirmation = (string)($_POST['confirm_password'] ?? '');

                if ($current === '') {
                    $errors[] = 'Vui lòng nhập mật khẩu hiện tại.';
                }
                if (strlen($new) < 8) {
                    $errors[] = 'Mật khẩu mới phải có ít nhất 8 ký tự.';
                }
                if ($new !== $confirmation) {
                    $errors[] = 'Mật khẩu xác nhận không khớp.';
                }
                if (!$errors && !$users->changePassword($username, $current, $new)) {
                    $errors[] = 'Mật khẩu hiện tại không đúng.';
                }

                if (!$errors) {
                    app_flash_set('ok', 'Đã đổi mật khẩu thành công.');
                    app_redirect('settings.php');
                }
            }
        }

        $csrf = app_csrf_token();
        $flash = app_flash_get();
        require __DIR__ . '/../views/settings/index.php';
    }
}
