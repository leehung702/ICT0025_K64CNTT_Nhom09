<?php
declare(strict_types=1);
require_once __DIR__.'/DatabaseModel.php';

class StudentPortalModel extends DatabaseModel
{
	private const REGISTRATIONS_PAGE_SIZE = 20;

	public function profile(int $studentId): ?array
	{
		$stmt = $this->db->prepare(
			'SELECT sv.id, sv.ma_sv, sv.ho_ten, sv.gioi_tinh, sv.ngay_sinh, sv.dien_thoai, sv.lop_id,
					l.ma_lop, l.ten_lop, l.khoa_hoc
			 FROM sinhvien sv
			 JOIN lop l ON l.id = sv.lop_id
			 WHERE sv.id = :id AND sv.deleted_at IS NULL AND l.deleted_at IS NULL'
		);
		$stmt->execute(['id' => $studentId]);
		$student = $stmt->fetch();
		return $student === false ? null : $student;
	}

	public function results(int $studentId, ?int $semester = null, ?string $academicYear = null): array
	{
		$sql = 'SELECT d.hoc_ky, d.nam_hoc, d.diem_qt, d.diem_thi, d.diem_tk, d.xep_loai, d.trang_thai,
					h.ma_hp, h.ten_hp, h.so_tin_chi
			 FROM diem d
			 JOIN hocphan h ON h.id = d.hocphan_id
			 WHERE d.sinhvien_id = :student_id AND d.deleted_at IS NULL';
		$params = ['student_id' => $studentId];
		if ($semester !== null) {
			$sql .= ' AND d.hoc_ky = :result_semester';
			$params['result_semester'] = $semester;
		}
		if ($academicYear !== null) {
			$sql .= ' AND d.nam_hoc = :result_academic_year';
			$params['result_academic_year'] = $academicYear;
		}
		$sql .= ' ORDER BY d.nam_hoc DESC, d.hoc_ky DESC, h.ma_hp';
		$stmt = $this->db->prepare($sql);
		$stmt->execute($params);
		return $stmt->fetchAll();
	}

	public function subjects(int $classId, int $semester, string $academicYear): array
	{
		$stmt = $this->db->prepare(
			'SELECT h.id, h.ma_hp, h.ten_hp, h.so_tin_chi,
				t.thu, t.tiet_bat_dau, t.so_tiet, t.phong, t.giang_vien
			 FROM hocphan h
			LEFT JOIN thoi_khoa_bieu t ON t.hocphan_id = h.id
				AND (t.lop_id = :class_id OR t.lop_id IS NULL)
				AND t.hoc_ky = :semester AND t.nam_hoc = :academic_year
			 WHERE h.deleted_at IS NULL ORDER BY h.ma_hp'
		);
		$stmt->execute(['class_id' => $classId, 'semester' => $semester, 'academic_year' => $academicYear]);
		return $stmt->fetchAll();
	}

	public function updateProfile(int $studentId, array $profile): bool
	{
		$stmt = $this->db->prepare(
			'UPDATE sinhvien
			 SET ho_ten = :ho_ten, gioi_tinh = :gioi_tinh, ngay_sinh = :ngay_sinh, dien_thoai = :dien_thoai
			 WHERE id = :id AND deleted_at IS NULL'
		);
		$profile['id'] = $studentId;
		$stmt->execute($profile);
		return $stmt->rowCount() > 0;
	}

	public function registrations(int $studentId, int $semester, string $academicYear): array
	{
		$stmt = $this->db->prepare(
			' SELECT d.id, d.hocphan_id, d.dang_ky_luc, d.trang_thai, d.ly_do_tu_choi,
				h.ma_hp, h.ten_hp, h.so_tin_chi, t.thu, t.tiet_bat_dau, t.so_tiet, t.phong, t.giang_vien
			 FROM dang_ky_hocphan d
			 JOIN hocphan h ON h.id = d.hocphan_id
			 JOIN sinhvien sv ON sv.id = d.sinhvien_id
			LEFT JOIN thoi_khoa_bieu t ON (t.lop_id = sv.lop_id OR t.lop_id IS NULL)
				AND t.hocphan_id = d.hocphan_id AND t.hoc_ky = d.hoc_ky AND t.nam_hoc = d.nam_hoc
			 WHERE d.sinhvien_id = :student_id AND d.hoc_ky = :semester AND d.nam_hoc = :academic_year
			 ORDER BY h.ma_hp'
		);
		$stmt->execute([
			'student_id' => $studentId,
			'semester' => $semester,
			'academic_year' => $academicYear,
		]);
		return $stmt->fetchAll();
	}

	public function schedule(int $studentId, int $classId, int $semester, string $academicYear): array
	{
		$stmt = $this->db->prepare(
			'SELECT t.thu, t.tiet_bat_dau, t.so_tiet, t.phong, t.giang_vien,
					h.ma_hp, h.ten_hp, d.dang_ky_luc
			 FROM dang_ky_hocphan d
			 JOIN hocphan h ON h.id = d.hocphan_id
			 LEFT JOIN thoi_khoa_bieu t
				ON (t.lop_id = :class_id OR t.lop_id IS NULL)
				AND t.hocphan_id = d.hocphan_id
				AND t.hoc_ky = d.hoc_ky
				AND t.nam_hoc = d.nam_hoc
			 WHERE d.sinhvien_id = :student_id
				AND d.trang_thai = \'Da_duyet\'
				AND d.hoc_ky = :semester
				AND d.nam_hoc = :academic_year
			 ORDER BY (t.thu IS NULL), t.thu, t.tiet_bat_dau, h.ma_hp'
		);
		$stmt->execute([
			'student_id' => $studentId,
			'class_id' => $classId,
			'semester' => $semester,
			'academic_year' => $academicYear,
		]);
		return $stmt->fetchAll();
	}

	public function register(int $studentId, int $subjectId, int $semester, string $academicYear): bool
	{
		$subject = $this->db->prepare('SELECT COUNT(*) FROM hocphan WHERE id = :id AND deleted_at IS NULL');
		$subject->execute(['id' => $subjectId]);
		if ((int)$subject->fetchColumn() === 0) {
			return false;
		}

		$stmt = $this->db->prepare(
			'SELECT COUNT(*) FROM dang_ky_hocphan
			 WHERE sinhvien_id = :student_id AND hocphan_id = :subject_id AND hoc_ky = :semester AND nam_hoc = :academic_year'
		);
		$stmt->execute([
			'student_id' => $studentId,
			'subject_id' => $subjectId,
			'semester' => $semester,
			'academic_year' => $academicYear,
		]);
		if ((int)$stmt->fetchColumn() > 0) {
			return false;
		}

		$stmt = $this->db->prepare(
			'INSERT INTO dang_ky_hocphan (sinhvien_id, hocphan_id, hoc_ky, nam_hoc, trang_thai)
			 VALUES (:student_id, :subject_id, :semester, :academic_year, \'Cho_duyet\')'
		);
		$stmt->execute([
			'student_id' => $studentId,
			'subject_id' => $subjectId,
			'semester' => $semester,
			'academic_year' => $academicYear,
		]);
		return true;
	}

	public function cancelRegistration(int $studentId, int $registrationId): bool
	{
		$stmt = $this->db->prepare(
			'DELETE FROM dang_ky_hocphan
			 WHERE id = :id AND sinhvien_id = :student_id AND trang_thai = \'Cho_duyet\''
		);
		$stmt->execute([
			'id' => $registrationId,
			'student_id' => $studentId,
		]);
		return $stmt->rowCount() > 0;
	}

	public function adminRegistrations(
		int $semester,
		string $academicYear,
		string $status = '',
		?int $classId = null,
		string $studentCode = '',
		int $page = 1
	): array
	{
		$from = ' FROM dang_ky_hocphan d
			 JOIN sinhvien sv ON sv.id = d.sinhvien_id AND sv.deleted_at IS NULL
			 JOIN lop l ON l.id = sv.lop_id AND l.deleted_at IS NULL
			 JOIN hocphan h ON h.id = d.hocphan_id AND h.deleted_at IS NULL
			 LEFT JOIN thoi_khoa_bieu t ON (t.lop_id = sv.lop_id OR t.lop_id IS NULL)
				AND t.hocphan_id = d.hocphan_id
				AND t.hoc_ky = d.hoc_ky
				AND t.nam_hoc = d.nam_hoc
			 WHERE d.hoc_ky = :semester AND d.nam_hoc = :academic_year';
		$params = ['semester' => $semester, 'academic_year' => $academicYear];
		if (in_array($status, ['Cho_duyet', 'Da_duyet', 'Tu_choi'], true)) {
			$from .= ' AND d.trang_thai = :status';
			$params['status'] = $status;
		}
		if ($classId !== null) {
			$from .= ' AND sv.lop_id = :class_id';
			$params['class_id'] = $classId;
		}
		if ($studentCode !== '') {
			$from .= ' AND sv.ma_sv LIKE :student_code';
			$params['student_code'] = '%'.$studentCode.'%';
		}
		$count = $this->db->prepare('SELECT COUNT(DISTINCT d.id)'.$from);
		$count->execute($params);
		$totalRows = (int)$count->fetchColumn();
		$totalPages = max(1, (int)ceil($totalRows / self::REGISTRATIONS_PAGE_SIZE));
		$page = min(max(1, $page), $totalPages);

		$stmt = $this->db->prepare(
			'SELECT d.id, d.sinhvien_id, d.hocphan_id, d.hoc_ky, d.nam_hoc, d.dang_ky_luc,
					d.trang_thai, d.ly_do_tu_choi, sv.ma_sv, sv.ho_ten, sv.lop_id,
					l.ma_lop, l.ten_lop, h.ma_hp, h.ten_hp, h.so_tin_chi,
					t.thu, t.tiet_bat_dau, t.so_tiet, t.phong, t.giang_vien'.$from.'
			 ORDER BY FIELD(d.trang_thai, \'Cho_duyet\', \'Da_duyet\', \'Tu_choi\'), sv.ma_sv, h.ma_hp
			 LIMIT :limit OFFSET :offset'
		);
		foreach ($params as $key => $value) {
			$stmt->bindValue(':'.$key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
		}
		$stmt->bindValue(':limit', self::REGISTRATIONS_PAGE_SIZE, PDO::PARAM_INT);
		$stmt->bindValue(':offset', ($page - 1) * self::REGISTRATIONS_PAGE_SIZE, PDO::PARAM_INT);
		$stmt->execute();

		return [
			'rows' => $stmt->fetchAll(),
			'page' => $page,
			'per_page' => self::REGISTRATIONS_PAGE_SIZE,
			'total_pages' => $totalPages,
			'total_rows' => $totalRows,
		];
	}

	public function updateRegistrationStatus(int $registrationId, string $status, ?string $reason = null): bool
	{
		if ($status === 'Da_duyet') {
			$sql = 'UPDATE dang_ky_hocphan SET trang_thai = \'Da_duyet\', duyet_luc = NOW(), ly_do_tu_choi = NULL WHERE id = :id';
			$params = ['id' => $registrationId];
		} elseif ($status === 'Tu_choi') {
			$sql = 'UPDATE dang_ky_hocphan SET trang_thai = \'Tu_choi\', duyet_luc = NOW(), ly_do_tu_choi = :reason WHERE id = :id';
			$params = ['id' => $registrationId, 'reason' => $reason];
		} else {
			$sql = 'UPDATE dang_ky_hocphan SET trang_thai = \'Cho_duyet\', duyet_luc = NULL, ly_do_tu_choi = NULL WHERE id = :id';
			$params = ['id' => $registrationId];
		}
		$stmt = $this->db->prepare($sql);
		$stmt->execute($params);
		return $stmt->rowCount() > 0;
	}

	public function saveSchedule(int $registrationId, int $weekday, int $startPeriod, int $periodCount, string $room, ?string $teacher): bool
	{
		$stmt = $this->db->prepare(
			'SELECT d.hocphan_id, d.hoc_ky, d.nam_hoc, sv.lop_id
			 FROM dang_ky_hocphan d JOIN sinhvien sv ON sv.id = d.sinhvien_id
			 WHERE d.id = :id AND d.trang_thai = \'Da_duyet\''
		);
		$stmt->execute(['id' => $registrationId]);
		$registration = $stmt->fetch();
		if ($registration === false) {
			return false;
		}

		$find = $this->db->prepare(
			'SELECT id FROM thoi_khoa_bieu
			 WHERE lop_id = :class_id AND hocphan_id = :subject_id
				AND hoc_ky = :semester AND nam_hoc = :academic_year'
		);
		$find->execute([
			'class_id' => $registration['lop_id'],
			'subject_id' => $registration['hocphan_id'],
			'semester' => $registration['hoc_ky'],
			'academic_year' => $registration['nam_hoc'],
		]);
		$existingId = $find->fetchColumn();
		$params = [
			'weekday' => $weekday,
			'start_period' => $startPeriod,
			'period_count' => $periodCount,
			'room' => $room,
			'teacher' => $teacher !== '' ? $teacher : null,
		];
		if ($existingId !== false) {
			$params['id'] = $existingId;
			$save = $this->db->prepare(
				'UPDATE thoi_khoa_bieu SET thu = :weekday, tiet_bat_dau = :start_period,
					so_tiet = :period_count, phong = :room, giang_vien = :teacher WHERE id = :id'
			);
		} else {
			$params += [
				'class_id' => $registration['lop_id'],
				'subject_id' => $registration['hocphan_id'],
				'semester' => $registration['hoc_ky'],
				'academic_year' => $registration['nam_hoc'],
			];
			$save = $this->db->prepare(
				'INSERT INTO thoi_khoa_bieu
					(lop_id, hocphan_id, hoc_ky, nam_hoc, thu, tiet_bat_dau, so_tiet, phong, giang_vien)
				 VALUES (:class_id, :subject_id, :semester, :academic_year, :weekday, :start_period,
					:period_count, :room, :teacher)'
			);
		}
		$save->execute($params);
		return true;
	}
}
