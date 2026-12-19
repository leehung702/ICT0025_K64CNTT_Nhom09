<?php
declare(strict_types=1); require_once __DIR__.'/DatabaseModel.php';
class SubjectModel extends DatabaseModel
{
    private const PAGE_SIZE = 20;

    public function all(int $page = 1): array
    {
        $count = $this->db->query('SELECT COUNT(*) FROM hocphan WHERE deleted_at IS NULL');
        $totalRows = (int)$count->fetchColumn();
        $totalPages = max(1, (int)ceil($totalRows / self::PAGE_SIZE));
        $page = min(max(1, $page), $totalPages);
        $statement = $this->db->prepare(
            'SELECT h.id, h.ma_hp, h.ten_hp, h.so_tin_chi,
                    t.hoc_ky, t.nam_hoc, t.thu, t.tiet_bat_dau, t.so_tiet, t.phong, t.giang_vien
             FROM hocphan h
             LEFT JOIN thoi_khoa_bieu t ON t.id = (
                 SELECT t2.id
                 FROM thoi_khoa_bieu t2
                 WHERE t2.hocphan_id = h.id AND t2.lop_id IS NULL
                 ORDER BY t2.nam_hoc DESC, t2.hoc_ky DESC, t2.id DESC
                 LIMIT 1
             )
             WHERE h.deleted_at IS NULL ORDER BY h.ma_hp
             LIMIT :limit OFFSET :offset'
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

    /** @return list<string> */
    public function lecturers(): array
    {
        $stmt = $this->db->query(
            "SELECT DISTINCT TRIM(giang_vien) AS ten_giang_vien
             FROM thoi_khoa_bieu
             WHERE giang_vien IS NOT NULL AND TRIM(giang_vien) <> ''
             ORDER BY ten_giang_vien"
        );
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public function get(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT id, ma_hp, ten_hp, so_tin_chi FROM hocphan WHERE id = :id AND deleted_at IS NULL');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function findByCode(string $code): ?array
    {
        $stmt = $this->db->prepare('SELECT id, ma_hp, ten_hp, so_tin_chi FROM hocphan WHERE ma_hp = :code AND deleted_at IS NULL');
        $stmt->execute(['code' => $code]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function save(array $data, ?int $id = null): void
    {
        if ($id !== null) {
            $stmt = $this->db->prepare(
                'UPDATE hocphan SET ma_hp = :ma_hp, ten_hp = :ten_hp, so_tin_chi = :so_tin_chi
                 WHERE id = :id AND deleted_at IS NULL'
            );
            $data['id'] = $id;
            $stmt->execute($data);
            return;
        }

        $stmt = $this->db->prepare('INSERT INTO hocphan (ma_hp, ten_hp, so_tin_chi) VALUES (:ma_hp, :ten_hp, :so_tin_chi)');
        $stmt->execute($data);
    }

    public function saveGlobalSchedule(
        int $subjectId,
        int $semester,
        string $academicYear,
        int $weekday,
        int $startPeriod,
        int $periodCount,
        string $room,
        ?string $teacher
    ): ?string {
        $find = $this->db->prepare(
            'SELECT id FROM thoi_khoa_bieu
             WHERE lop_id IS NULL AND hocphan_id = :subject_id AND hoc_ky = :semester AND nam_hoc = :academic_year'
        );
        $find->execute([
            'subject_id' => $subjectId,
            'semester' => $semester,
            'academic_year' => $academicYear,
        ]);
        $existingId = $find->fetchColumn();
        $endPeriod = $startPeriod + $periodCount - 1;
        $conflict = $this->db->prepare(
            'SELECT h.ma_hp, h.ten_hp, t.phong, t.giang_vien
             FROM thoi_khoa_bieu t
             JOIN hocphan h ON h.id = t.hocphan_id
             WHERE t.hoc_ky = :semester AND t.nam_hoc = :academic_year AND t.thu = :weekday
                AND t.id <> COALESCE(:exclude_id, 0)
               AND t.tiet_bat_dau <= :end_period
               AND (t.tiet_bat_dau + t.so_tiet - 1) >= :start_period
               AND (
                    LOWER(TRIM(t.phong)) = LOWER(TRIM(:room))
                    OR (
                         :teacher_present IS NOT NULL AND :teacher_nonempty <> \'\'
                         AND t.giang_vien IS NOT NULL
                         AND LOWER(TRIM(t.giang_vien)) = LOWER(TRIM(:teacher_value))
                    )
               )
             LIMIT 1'
        );
        $conflict->execute([
            'semester' => $semester,
            'academic_year' => $academicYear,
            'weekday' => $weekday,
            'exclude_id' => $existingId === false ? null : (int)$existingId,
            'end_period' => $endPeriod,
            'start_period' => $startPeriod,
            'room' => $room,
            'teacher_present' => $teacher !== null && trim($teacher) !== '' ? trim($teacher) : null,
            'teacher_nonempty' => $teacher !== null && trim($teacher) !== '' ? trim($teacher) : '',
            'teacher_value' => $teacher !== null && trim($teacher) !== '' ? trim($teacher) : null,
        ]);
        $conflictingSchedule = $conflict->fetch();
        if ($conflictingSchedule !== false) {
            $sameRoom = mb_strtolower(trim((string)$conflictingSchedule['phong'])) === mb_strtolower(trim($room));
            $sameTeacher = $teacher !== null && trim($teacher) !== ''
                && mb_strtolower(trim((string)($conflictingSchedule['giang_vien'] ?? ''))) === mb_strtolower(trim($teacher));
            $reason = $sameRoom && $sameTeacher
                ? 'phòng học và giảng viên'
                : ($sameRoom ? 'phòng học' : 'giảng viên');
            return 'Lịch bị trùng '.$reason.' với học phần '.$conflictingSchedule['ma_hp'].' – '.$conflictingSchedule['ten_hp'].'.';
        }
        $params = [
            'subject_id' => $subjectId,
            'semester' => $semester,
            'academic_year' => $academicYear,
            'weekday' => $weekday,
            'start_period' => $startPeriod,
            'period_count' => $periodCount,
            'room' => $room,
            'teacher' => $teacher !== null && trim($teacher) !== '' ? trim($teacher) : null,
        ];

        if ($existingId !== false) {
            $stmt = $this->db->prepare(
                'UPDATE thoi_khoa_bieu SET thu = :weekday, tiet_bat_dau = :start_period,
                 so_tiet = :period_count, phong = :room, giang_vien = :teacher WHERE id = :id'
            );
            $stmt->execute([
                'weekday' => $weekday,
                'start_period' => $startPeriod,
                'period_count' => $periodCount,
                'room' => $room,
                'teacher' => $teacher !== null && trim($teacher) !== '' ? trim($teacher) : null,
                'id' => (int)$existingId,
            ]);
        } else {
            $stmt = $this->db->prepare(
                'INSERT INTO thoi_khoa_bieu
                 (lop_id, hocphan_id, hoc_ky, nam_hoc, thu, tiet_bat_dau, so_tiet, phong, giang_vien)
                 VALUES (NULL, :subject_id, :semester, :academic_year, :weekday, :start_period,
                 :period_count, :room, :teacher)'
            );
            $stmt->execute($params);
        }
        return null;
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('UPDATE hocphan SET deleted_at = NOW() WHERE id = :id AND deleted_at IS NULL');
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() > 0;
    }

    public function restore(int $id): bool
    {
        $stmt = $this->db->prepare('UPDATE hocphan SET deleted_at = NULL WHERE id = :id AND deleted_at IS NOT NULL');
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() > 0;
    }

    public function trashed(): array
    {
        return $this->db->query(
            'SELECT id, ma_hp, ten_hp, so_tin_chi FROM hocphan WHERE deleted_at IS NOT NULL ORDER BY ma_hp'
        )->fetchAll();
    }
}
