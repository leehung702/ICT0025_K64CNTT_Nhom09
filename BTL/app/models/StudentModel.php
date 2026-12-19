<?php
declare(strict_types=1);
require_once __DIR__.'/DatabaseModel.php';

class StudentModel extends DatabaseModel
{
	private const DUMMY_PASSWORD_HASH = '$2y$10$7FuOX0n77iN9sMzuvAoUouYo/ynBR0I6GdQzov/KfRyGLeQtOnxJm';
	private const PAGE_SIZE = 20;

	public function classes(): array
	{
		return $this->db->query(
			'SELECT id, ma_lop, ten_lop FROM lop WHERE deleted_at IS NULL ORDER BY ma_lop'
		)->fetchAll();
	}

	public function all(int $page = 1): array
	{
		$count = $this->db->query(
			'SELECT COUNT(*) FROM sinhvien sv
			 JOIN lop l ON l.id = sv.lop_id
			 WHERE sv.deleted_at IS NULL AND l.deleted_at IS NULL'
		);
		$totalRows = (int)$count->fetchColumn();
		$totalPages = max(1, (int)ceil($totalRows / self::PAGE_SIZE));
		$page = min(max(1, $page), $totalPages);
		$statement = $this->db->prepare(
			'SELECT sv.id, sv.ma_sv, sv.ho_ten, sv.gioi_tinh, sv.ngay_sinh, sv.dien_thoai, l.ma_lop,
					CASE WHEN sv.must_change_password = 1 THEN \'Cần đổi lần đầu\' ELSE \'Đã đổi\' END AS mat_khau_trang_thai
			 FROM sinhvien sv
			 JOIN lop l ON l.id = sv.lop_id
			 WHERE sv.deleted_at IS NULL AND l.deleted_at IS NULL
			 ORDER BY sv.ma_sv LIMIT :limit OFFSET :offset'
		);
		$statement->bindValue(':limit', self::PAGE_SIZE, PDO::PARAM_INT);
		$statement->bindValue(':offset', ($page - 1) * self::PAGE_SIZE, PDO::PARAM_INT);
		$statement->execute();

		return [
			'rows' => $statement->fetchAll(),
			'page' => $page,
			'per_page' => self::PAGE_SIZE,
			'total_pages' => $totalPages,
			'total_rows' => $totalRows,
		];
	}

	public function searchOptions(string $query, int $limit = 20): array
	{
		$query = trim($query);
		if ($query === '') {
			return [];
		}

		$limit = min(max(1, $limit), 20);
		$pattern = '%'.app_like_escape($query).'%';
		$statement = $this->db->prepare(
			"SELECT sv.id, sv.ma_sv, sv.ho_ten, l.ma_lop
			 FROM sinhvien sv
			 LEFT JOIN lop l ON l.id = sv.lop_id AND l.deleted_at IS NULL
			 WHERE sv.deleted_at IS NULL
			   AND (sv.ma_sv LIKE :student_code ESCAPE '!'
					OR sv.ho_ten LIKE :student_name ESCAPE '!'
					OR l.ma_lop LIKE :class_code ESCAPE '!')
			 ORDER BY sv.ma_sv
			 LIMIT :limit"
		);
		$statement->bindValue(':student_code', $pattern);
		$statement->bindValue(':student_name', $pattern);
		$statement->bindValue(':class_code', $pattern);
		$statement->bindValue(':limit', $limit, PDO::PARAM_INT);
		$statement->execute();

		return $statement->fetchAll();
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
			password_verify($password, self::DUMMY_PASSWORD_HASH);
			return null;
		}
		$storedPassword = $student['mat_khau'];
		$passwordHash = is_string($storedPassword) ? $storedPassword : self::DUMMY_PASSWORD_HASH;
		$validPassword = password_verify($password, $passwordHash);
		$firstLogin = (int)$student['must_change_password'] === 1 && hash_equals($studentCode, $password);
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

	public function save(array $data, ?int $id = null, ?string $initialPassword = null): void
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

		if ($initialPassword !== null && $initialPassword !== '') {
			$data['mat_khau'] = password_hash($initialPassword, PASSWORD_DEFAULT);
			$stmt = $this->db->prepare(
				'INSERT INTO sinhvien (ma_sv, ho_ten, gioi_tinh, ngay_sinh, dien_thoai, lop_id, mat_khau, must_change_password)
				 VALUES (:ma_sv, :ho_ten, :gioi_tinh, :ngay_sinh, :dien_thoai, :lop_id, :mat_khau, 0)'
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
