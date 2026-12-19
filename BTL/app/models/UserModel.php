<?php
declare(strict_types=1);

final class UserModel
{
    private const DUMMY_PASSWORD_HASH = '$2y$10$7FuOX0n77iN9sMzuvAoUouYo/ynBR0I6GdQzov/KfRyGLeQtOnxJm';
    private const LOGIN_FAILURE_LIMIT = 5;
    private const LOGIN_LOCK_SECONDS = 600;
    private const LOGIN_WINDOW_SECONDS = 900;

    public function __construct(private PDO $db)
    {
    }

    public function profile(string $username): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT nd.id, nd.ten_dang_nhap, tt.ho_ten, tt.so_dien_thoai, tt.email
             FROM nguoi_dung nd
             LEFT JOIN thong_tin_ca_nhan tt ON tt.user_id = nd.id
             WHERE nd.ten_dang_nhap = :username'
        );
        $stmt->execute(['username' => $username]);
        $profile = $stmt->fetch();
        if ($profile === false) {
            return null;
        }
        $profile['ho_ten'] = $profile['ho_ten'] ?? 'Quản trị viên';
        return $profile;
    }

    public function updateProfile(string $currentUsername, array $profile): void
    {
        $this->db->beginTransaction();
        try {
            $lookup = $this->db->prepare('SELECT id FROM nguoi_dung WHERE ten_dang_nhap = :username');
            $lookup->execute(['username' => $currentUsername]);
            $userId = $lookup->fetchColumn();
            if ($userId === false) {
                throw new RuntimeException('Không tìm thấy tài khoản để cập nhật thông tin cá nhân.');
            }

            $updateUsername = $this->db->prepare(
                'UPDATE nguoi_dung SET ten_dang_nhap = :username WHERE id = :id'
            );
            $updateUsername->execute(['username' => $profile['ten_dang_nhap'], 'id' => $userId]);

            $updateProfile = $this->db->prepare(
                'INSERT INTO thong_tin_ca_nhan (user_id, ho_ten, so_dien_thoai, email)
                 VALUES (:user_id, :ho_ten, :so_dien_thoai, :email)
                 ON DUPLICATE KEY UPDATE
                    ho_ten = VALUES(ho_ten),
                    so_dien_thoai = VALUES(so_dien_thoai),
                    email = VALUES(email)'
            );
            $updateProfile->execute([
                'user_id' => $userId,
                'ho_ten' => $profile['ho_ten'],
                'so_dien_thoai' => $profile['so_dien_thoai'] !== '' ? $profile['so_dien_thoai'] : null,
                'email' => $profile['email'] !== '' ? $profile['email'] : null,
            ]);
            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    public function verify(string $username, string $password): bool
    {
        $stmt = $this->db->prepare('SELECT mat_khau FROM nguoi_dung WHERE ten_dang_nhap = :username');
        $stmt->execute(['username' => $username]);
        $hash = $stmt->fetchColumn();
        $passwordHash = is_string($hash) ? $hash : self::DUMMY_PASSWORD_HASH;
        $verified = password_verify($password, $passwordHash);

        return is_string($hash) && $verified;
    }

    public function loginLockRemaining(string $username, string $ipAddress): int
    {
        [$ipHash, $usernameHash] = $this->loginKeyHashes($username, $ipAddress);
        $stmt = $this->db->prepare(
            'SELECT locked_until FROM auth_login_limits WHERE ip_hash = :ip_hash AND username_hash = :username_hash'
        );
        $stmt->execute(['ip_hash' => $ipHash, 'username_hash' => $usernameHash]);
        $lockedUntil = $stmt->fetchColumn();
        if ($lockedUntil === false || $lockedUntil === null) {
            return 0;
        }

        return max(0, (int)$lockedUntil - time());
    }

    public function recordLoginFailure(string $username, string $ipAddress): int
    {
        $now = time();
        [$ipHash, $usernameHash] = $this->loginKeyHashes($username, $ipAddress);

        $cleanup = $this->db->prepare(
            'DELETE FROM auth_login_limits
             WHERE window_started_at < :oldest_window
               AND (locked_until IS NULL OR locked_until < :now)'
        );
        $cleanup->execute(['oldest_window' => $now - self::LOGIN_WINDOW_SECONDS, 'now' => $now]);

        $this->db->beginTransaction();
        try {
            $insert = $this->db->prepare(
                'INSERT IGNORE INTO auth_login_limits (ip_hash, username_hash, failed_attempts, window_started_at)
                 VALUES (:ip_hash, :username_hash, 0, :window_started_at)'
            );
            $insert->execute([
                'ip_hash' => $ipHash,
                'username_hash' => $usernameHash,
                'window_started_at' => $now,
            ]);

            $select = $this->db->prepare(
                'SELECT failed_attempts, window_started_at, locked_until
                 FROM auth_login_limits
                 WHERE ip_hash = :ip_hash AND username_hash = :username_hash
                 FOR UPDATE'
            );
            $select->execute(['ip_hash' => $ipHash, 'username_hash' => $usernameHash]);
            $attempt = $select->fetch(PDO::FETCH_ASSOC);
            if ($attempt === false) {
                throw new RuntimeException('Không thể ghi nhận lần đăng nhập thất bại.');
            }

            $failedAttempts = (int)$attempt['failed_attempts'];
            $windowStartedAt = (int)$attempt['window_started_at'];
            $lockedUntil = $attempt['locked_until'] === null ? null : (int)$attempt['locked_until'];
            if ($lockedUntil !== null && $lockedUntil > $now) {
                $this->db->commit();
                return $lockedUntil - $now;
            }
            if ($windowStartedAt <= $now - self::LOGIN_WINDOW_SECONDS
                || ($lockedUntil !== null && $lockedUntil <= $now)) {
                $failedAttempts = 0;
                $windowStartedAt = $now;
            }

            $failedAttempts++;
            $lockedUntil = $failedAttempts >= self::LOGIN_FAILURE_LIMIT
                ? $now + self::LOGIN_LOCK_SECONDS
                : null;
            $update = $this->db->prepare(
                'UPDATE auth_login_limits
                 SET failed_attempts = :failed_attempts, window_started_at = :window_started_at, locked_until = :locked_until
                 WHERE ip_hash = :ip_hash AND username_hash = :username_hash'
            );
            $update->execute([
                'failed_attempts' => $failedAttempts,
                'window_started_at' => $windowStartedAt,
                'locked_until' => $lockedUntil,
                'ip_hash' => $ipHash,
                'username_hash' => $usernameHash,
            ]);
            $this->db->commit();

            return $lockedUntil === null ? 0 : $lockedUntil - $now;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    public function clearLoginFailures(string $username, string $ipAddress): void
    {
        [$ipHash, $usernameHash] = $this->loginKeyHashes($username, $ipAddress);
        $stmt = $this->db->prepare(
            'DELETE FROM auth_login_limits WHERE ip_hash = :ip_hash AND username_hash = :username_hash'
        );
        $stmt->execute(['ip_hash' => $ipHash, 'username_hash' => $usernameHash]);
    }

    /** @return array{0: string, 1: string} */
    private function loginKeyHashes(string $username, string $ipAddress): array
    {
        return [
            hash('sha256', $ipAddress),
            hash('sha256', mb_strtolower(trim($username), 'UTF-8')),
        ];
    }

    public function changePassword(string $username, string $currentPassword, string $newPassword): bool
    {
        $stmt = $this->db->prepare('SELECT mat_khau FROM nguoi_dung WHERE ten_dang_nhap = :username');
        $stmt->execute(['username' => $username]);
        $hash = $stmt->fetchColumn();
        if (!is_string($hash) || !password_verify($currentPassword, $hash)) {
            return false;
        }

        $update = $this->db->prepare(
            'UPDATE nguoi_dung SET mat_khau = :password WHERE ten_dang_nhap = :username'
        );
        $update->execute([
            'password' => password_hash($newPassword, PASSWORD_DEFAULT),
            'username' => $username,
        ]);

        return $update->rowCount() === 1;
    }
}
