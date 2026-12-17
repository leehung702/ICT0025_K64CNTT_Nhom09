<?php
declare(strict_types=1);

final class UserModel
{
    public function __construct(private PDO $db)
    {
    }

    public function ensureDefaultAdmin(): void
    {
        $this->db->exec(
            'CREATE TABLE IF NOT EXISTS nguoi_dung (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                ten_dang_nhap VARCHAR(50) NOT NULL,
                mat_khau VARCHAR(255) NOT NULL,
                ho_ten VARCHAR(120) NOT NULL DEFAULT \'Quản trị viên\',
                so_dien_thoai VARCHAR(25) NULL,
                email VARCHAR(255) NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_nguoi_dung_ten_dang_nhap (ten_dang_nhap)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        $columns = [
            'ho_ten' => 'ALTER TABLE nguoi_dung ADD COLUMN ho_ten VARCHAR(120) NOT NULL DEFAULT \'Quản trị viên\'',
            'so_dien_thoai' => 'ALTER TABLE nguoi_dung ADD COLUMN so_dien_thoai VARCHAR(25) NULL',
            'email' => 'ALTER TABLE nguoi_dung ADD COLUMN email VARCHAR(255) NULL',
        ];
        $columnCheck = $this->db->prepare(
            'SELECT COUNT(*) FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND COLUMN_NAME = :column'
        );
        foreach ($columns as $column => $alterSql) {
            $columnCheck->execute(['table' => 'nguoi_dung', 'column' => $column]);
            if ((int)$columnCheck->fetchColumn() === 0) {
                $this->db->exec($alterSql);
            }
        }

        $this->db->exec(
            'CREATE TABLE IF NOT EXISTS thong_tin_ca_nhan (
                user_id INT UNSIGNED NOT NULL,
                ho_ten VARCHAR(120) NOT NULL,
                so_dien_thoai VARCHAR(25) NULL,
                email VARCHAR(255) NULL,
                PRIMARY KEY (user_id),
                CONSTRAINT fk_thong_tin_ca_nhan_nguoi_dung
                    FOREIGN KEY (user_id) REFERENCES nguoi_dung (id)
                    ON UPDATE CASCADE ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        if ((int)$this->db->query('SELECT COUNT(*) FROM nguoi_dung')->fetchColumn() === 0) {
            $stmt = $this->db->prepare(
                'INSERT IGNORE INTO nguoi_dung (ten_dang_nhap, mat_khau, ho_ten) VALUES (:username, :password, :name)'
            );
            $stmt->execute([
                'username' => 'admin',
                'password' => password_hash('123456', PASSWORD_DEFAULT),
                'name' => 'Quản trị viên',
            ]);
        }

        $this->db->exec(
            'INSERT IGNORE INTO thong_tin_ca_nhan (user_id, ho_ten, so_dien_thoai, email)
             SELECT id, ho_ten, so_dien_thoai, email FROM nguoi_dung'
        );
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

        return is_string($hash) && password_verify($password, $hash);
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
