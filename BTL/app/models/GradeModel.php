<?php
declare(strict_types=1);
require_once __DIR__.'/DatabaseModel.php';
const TRANG_THAI=['Chua_nhap'=>'Chưa nhập','Da_nhap'=>'Đã nhập','Da_khoa'=>'Đã khóa'];
const XEP_LOAI=['A','B','C','D','F'];
const TRONG_SO_QT=0.4; const TRONG_SO_THI=0.6;
class GradeModel extends DatabaseModel
{
    private const PAGE_SIZE = 20;

    public function options():array { return ['subjects'=>$this->db->query('SELECT id,ma_hp,ten_hp,so_tin_chi FROM hocphan WHERE deleted_at IS NULL ORDER BY ma_hp')->fetchAll(),'classes'=>$this->db->query('SELECT id,ma_lop,ten_lop,khoa_hoc FROM lop ORDER BY ma_lop')->fetchAll()]; }
    public function studentOption(int $id):?array { $st=$this->db->prepare('SELECT sv.id,sv.ma_sv,sv.ho_ten,l.ma_lop FROM sinhvien sv LEFT JOIN lop l ON l.id=sv.lop_id WHERE sv.id=:id AND sv.deleted_at IS NULL');$st->execute(['id'=>$id]);$row=$st->fetch();return$row===false?null:$row; }
    public function parseScore(string $raw,string $label):array { $s=str_replace(',','.',$raw); if($s==='')return[null,null]; if(!preg_match('/^[+-]?\d+(\.\d+)?$/',$s))return[null,"$label phải là một số (ví dụ 7.5)."]; $v=(float)$s; if($v<0||$v>10)return[null,"$label phải nằm trong khoảng 0 đến 10."]; $parts=explode('.',$s); if(isset($parts[1])&&strlen(rtrim($parts[1],'0'))>2)return[null,"$label chỉ được tối đa 2 chữ số thập phân."]; return[round($v,2),null]; }
    public function calculate(float $qt,float $thi):float { return round(TRONG_SO_QT*$qt+TRONG_SO_THI*$thi,2); }
    public function grade(float $tk):string { if($tk>=8.5)return'A';if($tk>=7)return'B';if($tk>=5.5)return'C';if($tk>=4)return'D';return'F'; }
    public function get(int $id):?array { $st=$this->db->prepare('SELECT d.*,sv.ma_sv,sv.ho_ten,hp.ma_hp,hp.ten_hp FROM diem d JOIN sinhvien sv ON sv.id=d.sinhvien_id JOIN hocphan hp ON hp.id=d.hocphan_id WHERE d.id=:id');$st->execute(['id'=>$id]);$r=$st->fetch();return$r===false?null:$r; }
    public function findDuplicate(int $studentId,int $subjectId,int $semester,string $academicYear,?int $exceptId=null):?array { $sql='SELECT id,deleted_at FROM diem WHERE sinhvien_id=:sv AND hocphan_id=:hp AND hoc_ky=:hk AND nam_hoc=:nh';$params=['sv'=>$studentId,'hp'=>$subjectId,'hk'=>$semester,'nh'=>$academicYear];if($exceptId!==null){$sql.=' AND id<>:id';$params['id']=$exceptId;}$st=$this->db->prepare($sql);$st->execute($params);$row=$st->fetch();return$row===false?null:$row; }
    public function search(array $f, int $page = 1): array
    {
        [$where, $params] = $this->searchWhere($f);
        $count = $this->db->prepare(
            'SELECT COUNT(*) FROM diem d
             JOIN sinhvien sv ON sv.id = d.sinhvien_id
             JOIN hocphan hp ON hp.id = d.hocphan_id
             LEFT JOIN lop l ON l.id = sv.lop_id'.$where
        );
        $count->execute($params);
        $totalRows = (int)$count->fetchColumn();
        $totalPages = max(1, (int)ceil($totalRows / self::PAGE_SIZE));
        $page = min(max(1, $page), $totalPages);

        $statement = $this->db->prepare(
            'SELECT d.id, d.hoc_ky, d.nam_hoc, d.diem_qt, d.diem_thi, d.diem_tk, d.xep_loai,
                    d.trang_thai, d.deleted_at, sv.ma_sv, sv.ho_ten, l.ma_lop,
                    hp.ma_hp, hp.ten_hp, hp.so_tin_chi
             FROM diem d
             JOIN sinhvien sv ON sv.id = d.sinhvien_id
             JOIN hocphan hp ON hp.id = d.hocphan_id
             LEFT JOIN lop l ON l.id = sv.lop_id'.$where.'
             ORDER BY d.nam_hoc DESC, d.hoc_ky, sv.ma_sv, hp.ma_hp
             LIMIT :limit OFFSET :offset'
        );
        foreach ($params as $key => $value) {
            $statement->bindValue(':'.$key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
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

    public function statistics(array $filters): array
    {
        [$where, $params] = $this->searchWhere($filters);
        $statement = $this->db->prepare(
            'SELECT AVG(d.diem_tk) AS average_score,
                    COUNT(DISTINCT sv.id) AS student_count,
                    SUM(CASE WHEN d.diem_tk IS NOT NULL THEN d.diem_tk * hp.so_tin_chi ELSE 0 END) AS weighted_total,
                    SUM(CASE WHEN d.diem_tk IS NOT NULL THEN hp.so_tin_chi ELSE 0 END) AS weighted_credits
             FROM diem d
             JOIN sinhvien sv ON sv.id = d.sinhvien_id
             JOIN hocphan hp ON hp.id = d.hocphan_id
             LEFT JOIN lop l ON l.id = sv.lop_id'.$where
        );
        $statement->execute($params);
        $statistics = $statement->fetch();
        $average = $statistics['average_score'] === null ? null : (float)$statistics['average_score'];
        $weightedCredits = (int)$statistics['weighted_credits'];
        $weightedAverage = (int)$statistics['student_count'] === 1 && $weightedCredits > 0
            ? (float)$statistics['weighted_total'] / $weightedCredits
            : null;

        return ['average' => $average, 'weighted_average' => $weightedAverage];
    }

    private function searchWhere(array $filters): array
    {
        $conditions = ['d.deleted_at IS NULL'];
        $params = [];
        $query = trim((string)($filters['q'] ?? ''));
        if ($query !== '') {
            $conditions[] = "(sv.ma_sv LIKE :q1 ESCAPE '!' OR sv.ho_ten LIKE :q2 ESCAPE '!')";
            $params['q1'] = $params['q2'] = '%'.app_like_escape($query).'%';
        }
        if (!empty($filters['hp'])) {
            $conditions[] = 'd.hocphan_id = :hp';
            $params['hp'] = (int)$filters['hp'];
        }
        if (!empty($filters['lop'])) {
            $conditions[] = 'sv.lop_id = :lop';
            $params['lop'] = (int)$filters['lop'];
        }
        if (($filters['xl'] ?? '') === 'CHUA') {
            $conditions[] = 'd.xep_loai IS NULL';
        } elseif (in_array($filters['xl'] ?? '', XEP_LOAI, true)) {
            $conditions[] = 'd.xep_loai = :xl';
            $params['xl'] = $filters['xl'];
        }
        if (array_key_exists($filters['tt'] ?? '', TRANG_THAI)) {
            $conditions[] = 'd.trang_thai = :tt';
            $params['tt'] = $filters['tt'];
        }
        if (!empty($filters['hk'])) {
            $conditions[] = 'd.hoc_ky = :hk';
            $params['hk'] = (int)$filters['hk'];
        }
        if (!empty($filters['nh'])) {
            $conditions[] = 'd.nam_hoc = :nh';
            $params['nh'] = $filters['nh'];
        }

        return [' WHERE '.implode(' AND ', $conditions), $params];
    }
    public function create(array $d):string { $st=$this->db->prepare('INSERT INTO diem(sinhvien_id,hocphan_id,hoc_ky,nam_hoc,diem_qt,diem_thi,diem_tk,xep_loai,trang_thai) VALUES(:sv,:hp,:hk,:nh,:qt,:thi,:tk,:xl,:tt)');$st->execute($d);return'Da_nhap'; }
    public function update(int $id,array $d):bool { $st=$this->db->prepare('UPDATE diem SET hoc_ky=:hk,nam_hoc=:nh,diem_qt=:qt,diem_thi=:thi,diem_tk=:tk,xep_loai=:xl,trang_thai=:tt WHERE id=:id AND trang_thai<>\'Da_khoa\' AND deleted_at IS NULL');$d['id']=$id;$st->execute($d);return$st->rowCount()>0; }
    public function lock(int $id):bool { $st=$this->db->prepare("UPDATE diem SET trang_thai='Da_khoa' WHERE id=:id AND trang_thai='Da_nhap' AND deleted_at IS NULL");$st->execute(['id'=>$id]);return$st->rowCount()>0; }
    public function delete(int $id):bool { $st=$this->db->prepare("UPDATE diem SET deleted_at=NOW() WHERE id=:id AND trang_thai<> 'Da_khoa' AND deleted_at IS NULL");$st->execute(['id'=>$id]);return$st->rowCount()>0; }
    public function restore(int $id):bool { $st=$this->db->prepare('UPDATE diem SET deleted_at=NULL WHERE id=:id AND deleted_at IS NOT NULL');$st->execute(['id'=>$id]);return$st->rowCount()>0; }
    public function trashed():array { return $this->db->query('SELECT d.id,d.hoc_ky,d.nam_hoc,d.diem_qt,d.diem_thi,d.diem_tk,d.xep_loai,d.trang_thai,d.deleted_at,sv.ma_sv,sv.ho_ten,hp.ma_hp,hp.ten_hp FROM diem d JOIN sinhvien sv ON sv.id=d.sinhvien_id JOIN hocphan hp ON hp.id=d.hocphan_id WHERE d.deleted_at IS NOT NULL ORDER BY d.deleted_at DESC')->fetchAll(); }
}
