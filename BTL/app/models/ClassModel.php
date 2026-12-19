<?php
declare(strict_types=1);
require_once __DIR__.'/DatabaseModel.php';

class ClassModel extends DatabaseModel
{
    public function all(): array
    {
        return $this->db->query(
            'SELECT l.id, l.ma_lop, l.ten_lop, l.khoa_hoc, COUNT(sv.id) AS so_sinh_vien
             FROM lop l
             LEFT JOIN sinhvien sv ON sv.lop_id = l.id AND sv.deleted_at IS NULL
             WHERE l.deleted_at IS NULL
             GROUP BY l.id, l.ma_lop, l.ten_lop, l.khoa_hoc
             ORDER BY l.ma_lop'
        )->fetchAll();
    }

    public function get(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT id, ma_lop, ten_lop, khoa_hoc FROM lop WHERE id = :id AND deleted_at IS NULL');
        $stmt->execute(['id' => $id]);
        $class = $stmt->fetch();
        return $class === false ? null : $class;
    }

    public function codeExists(string $code, ?int $exceptId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM lop WHERE ma_lop = :ma_lop';
        $params = ['ma_lop' => $code];
        if ($exceptId !== null) {
            $sql .= ' AND id <> :id';
            $params['id'] = $exceptId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn() > 0;
    }

    public function studentCount(int $id): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM sinhvien WHERE lop_id = :id AND deleted_at IS NULL');
        $stmt->execute(['id' => $id]);
        return (int)$stmt->fetchColumn();
    }

    public function save(array $data, ?int $id = null): void
    {
        if ($id !== null) {
            $data['id'] = $id;
            $stmt = $this->db->prepare(
                'UPDATE lop SET ma_lop = :ma_lop, ten_lop = :ten_lop, khoa_hoc = :khoa_hoc WHERE id = :id AND deleted_at IS NULL'
            );
            $stmt->execute($data);
            return;
        }

        $stmt = $this->db->prepare(
            'INSERT INTO lop (ma_lop, ten_lop, khoa_hoc) VALUES (:ma_lop, :ten_lop, :khoa_hoc)'
        );
        $stmt->execute($data);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('UPDATE lop SET deleted_at = NOW() WHERE id = :id AND deleted_at IS NULL');
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() > 0;
    }

    public function restore(int $id): bool
    {
        $stmt = $this->db->prepare('UPDATE lop SET deleted_at = NULL WHERE id = :id AND deleted_at IS NOT NULL');
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() > 0;
    }

    public function trashed(): array
    {
        return $this->db->query(
            'SELECT id, ma_lop, ten_lop, khoa_hoc FROM lop WHERE deleted_at IS NOT NULL ORDER BY ma_lop'
        )->fetchAll();
    }
}
