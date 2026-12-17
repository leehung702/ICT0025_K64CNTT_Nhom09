<?php
declare(strict_types=1);
require_once __DIR__.'/DatabaseModel.php';

class StudentModel extends DatabaseModel
{
	public function classes(): array
	{
		return $this->db->query(
			'SELECT id, ma_lop, ten_lop FROM lop WHERE deleted_at IS NULL ORDER BY ma_lop'
		)->fetchAll();
	}

	public function all(): array
	{
		return $this->db->query(
			'SELECT sv.id, sv.ma_sv, sv.ho_ten, sv.gioi_tinh, sv.ngay_sinh, sv.dien_thoai, l.ma_lop,
					CASE WHEN sv.must_change_password = 1 THEN \'Cần đổi lần đầu\' ELSE \'Đã đổi\' END AS mat_khau_trang_thai
			 FROM sinhvien sv
			 JOIN lop l ON l.id = sv.lop_id
			 WHERE sv.deleted_at IS NULL AND l.deleted_at IS NULL
			 ORDER BY sv.ma_sv'
		)->fetchAll();
	}

	/** @return list<string> */
	public function codes(): array
	{
		return $this->db->query(
			'SELECT ma_sv FROM sinhvien WHERE deleted_at IS NULL ORDER BY ma_sv'
		)->fetchAll(PDO::FETCH_COLUMN);
	}

	public function get(int $id): ?array
	{
		$stmt = $this->db->prepare(
			'SELECT id, ma_sv, ho_ten, gioi_tinh, ngay_sinh, dien_thoai, lop_id
			 FROM sinhvien WHERE id = :id AND deleted_at IS NULL'
		);
		$stmt->execute(['id' => $id]);
		$student = $stmt->fetch();
		return $student === false ? null : $student;
	}

	public function authenticate(string $studentCode, string $password): ?array
	{
		$stmt = $this->db->prepare(
			'SELECT id, ma_sv, ho_ten, mat_khau, must_change_password
			 FROM sinhvien
			 WHERE ma_sv = :ma_sv AND deleted_at IS NULL'
		);
		$stmt->execute(['ma_sv' => $studentCode]);
		$student = $stmt->fetch();
		if ($student === false) {
			return null;
		}
		$storedPassword = $student['mat_khau'];
		$firstLogin = (int)$student['must_change_password'] === 1 && hash_equals($studentCode, $password);
		$validPassword = !$firstLogin && is_string($storedPassword) && password_verify($password, $storedPassword);
		if (!$validPassword && !$firstLogin) {
			return null;
		}
		unset($student['mat_khau']);
		return $student;
	}

	public function setPassword(int $id, string $password, bool $forceChange = true): bool
	{
		$stmt = $this->db->prepare(
			'UPDATE sinhvien SET mat_khau = :mat_khau, must_change_password = :must_change_password WHERE id = :id AND deleted_at IS NULL'
		);
		$stmt->execute([
			'mat_khau' => password_hash($password, PASSWORD_DEFAULT),
			'must_change_password' => $forceChange ? 1 : 0,
			'id' => $id,
		]);
		return $stmt->rowCount() > 0;
	}

	public function changePassword(int $id, string $currentPassword, string $newPassword): bool
	{
		$stmt = $this->db->prepare('SELECT ma_sv, mat_khau, must_change_password FROM sinhvien WHERE id = :id AND deleted_at IS NULL');
		$stmt->execute(['id' => $id]);
		$student = $stmt->fetch();
		$validCurrentPassword = $student !== false && ((int)$student['must_change_password'] === 1
			? hash_equals((string)$student['ma_sv'], $currentPassword)
			: (is_string($student['mat_khau']) && password_verify($currentPassword, $student['mat_khau'])));
		if (!$validCurrentPassword) {
			return false;
		}

		return $this->setPassword($id, $newPassword, false);
	}

	public function save(array $data, ?int $id = null): void
	{
		$data['dien_thoai'] = $data['dien_thoai'] ?? null;
		if ($id !== null) {
			$data['id'] = $id;
			$stmt = $this->db->prepare(
				'UPDATE sinhvien
				 SET ma_sv = :ma_sv, ho_ten = :ho_ten, gioi_tinh = :gioi_tinh, ngay_sinh = :ngay_sinh, dien_thoai = :dien_thoai, lop_id = :lop_id
				 WHERE id = :id AND deleted_at IS NULL'
			);
			$stmt->execute($data);
			return;
		}

		$stmt = $this->db->prepare(
			'INSERT INTO sinhvien (ma_sv, ho_ten, gioi_tinh, ngay_sinh, dien_thoai, lop_id)
			 VALUES (:ma_sv, :ho_ten, :gioi_tinh, :ngay_sinh, :dien_thoai, :lop_id)'
		);
		$stmt->execute($data);
	}

	public function delete(int $id): bool
	{
		$stmt = $this->db->prepare('UPDATE sinhvien SET deleted_at = NOW() WHERE id = :id AND deleted_at IS NULL');
		$stmt->execute(['id' => $id]);
		return $stmt->rowCount() > 0;
	}

	public function restore(int $id): bool
	{
		$stmt = $this->db->prepare('UPDATE sinhvien SET deleted_at = NULL WHERE id = :id AND deleted_at IS NOT NULL');
		$stmt->execute(['id' => $id]);
		return $stmt->rowCount() > 0;
	}

	public function trashed(): array
	{
		return $this->db->query(
			'SELECT sv.id, sv.ma_sv, sv.ho_ten, sv.gioi_tinh, l.ma_lop
			 FROM sinhvien sv
			 JOIN lop l ON l.id = sv.lop_id
			 WHERE sv.deleted_at IS NOT NULL
			 ORDER BY sv.ma_sv'
		)->fetchAll();
	}
}
