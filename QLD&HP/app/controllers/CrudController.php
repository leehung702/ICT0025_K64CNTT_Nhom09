<?php
declare(strict_types=1);

require_once __DIR__.'/../models/StudentModel.php';
require_once __DIR__.'/../models/SubjectModel.php';
require_once __DIR__.'/../models/GradeModel.php';
require_once __DIR__.'/../models/ClassModel.php';
require_once __DIR__.'/../models/StudentPortalModel.php';

class CrudController
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function students(): void
    {
        $model = new StudentModel($this->db);
        $errors = [];
        $editId = null;
        $old = [
            'ma_sv' => '',
            'ho_ten' => '',
            'gioi_tinh' => 'Nam',
            'ngay_sinh' => '',
            'dien_thoai' => '',
            'lop_id' => '',
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['action'] ?? '') === 'export_csv') {
            $this->exportStudentsCsv($model);
        }
        if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['action'] ?? '') === 'export_excel') {
            $this->exportStudentsExcel();
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!app_csrf_ok($_POST)) {
                app_flash_set('error', 'Phiên làm việc không hợp lệ.');
                app_redirect('student.php');
            }

            $action = (string)($_POST['action'] ?? 'create');
            if ($action === 'import_csv') {
                $this->importStudentsCsv($model);
            }
            if ($action === 'delete') {
                $id = app_doc_id($_POST['id'] ?? null);
                if ($id !== null) {
                    $deleted = $model->delete($id);
                    app_flash_set(
                        $deleted ? 'ok' : 'error',
                        $deleted ? 'Đã xóa sinh viên.' : 'Không xóa được sinh viên.'
                    );
                }
                app_redirect('student.php');
            }

            $editId = $action === 'update' ? app_doc_id($_POST['id'] ?? null) : null;
            $old = [
                'ma_sv' => trim((string)($_POST['ma_sv'] ?? '')),
                'ho_ten' => trim((string)($_POST['ho_ten'] ?? '')),
                'gioi_tinh' => (string)($_POST['gioi_tinh'] ?? 'Nam'),
                'ngay_sinh' => trim((string)($_POST['ngay_sinh'] ?? '')),
                'dien_thoai' => trim((string)($_POST['dien_thoai'] ?? '')),
                'lop_id' => trim((string)($_POST['lop_id'] ?? '')),
            ];
			$studentPassword = trim((string)($_POST['student_password'] ?? ''));
            $classId = app_doc_id($old['lop_id']);

            if ($old['ma_sv'] === '') {
                $errors[] = 'Vui lòng nhập mã sinh viên.';
            }
            if ($old['ho_ten'] === '') {
                $errors[] = 'Vui lòng nhập họ tên.';
            }
            if (!in_array($old['gioi_tinh'], ['Nam', 'Nữ', 'Khác'], true)) {
                $errors[] = 'Giới tính không hợp lệ.';
            }
            if ($classId === null) {
                $errors[] = 'Vui lòng chọn lớp.';
            }
            if ($old['ngay_sinh'] !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $old['ngay_sinh'])) {
                $errors[] = 'Ngày sinh không hợp lệ.';
            }
			if ($studentPassword !== '' && mb_strlen($studentPassword) < 8) {
				$errors[] = 'Mật khẩu đặt lại phải có ít nhất 8 ký tự.';
			}
            if ($old['dien_thoai'] !== '' && (!preg_match('/^[+0-9(). -]{7,25}$/', $old['dien_thoai']) || preg_match_all('/[0-9]/', $old['dien_thoai']) < 7)) {
                $errors[] = 'Số điện thoại không hợp lệ.';
            }
            if (!$errors) {
                $sql = 'SELECT COUNT(*) FROM sinhvien WHERE ma_sv = :ma_sv';
                $params = ['ma_sv' => $old['ma_sv']];
                if ($editId !== null) {
                    $sql .= ' AND id <> :exclude_id';
                    $params['exclude_id'] = $editId;
                }
                $stmt = $this->db->prepare($sql);
                $stmt->execute($params);
                if ((int)$stmt->fetchColumn() > 0) {
                    $errors[] = 'Mã sinh viên đã tồn tại.';
                }
            }

            if (!$errors) {
                $model->save([
                    'ma_sv' => $old['ma_sv'],
                    'ho_ten' => $old['ho_ten'],
                    'gioi_tinh' => $old['gioi_tinh'],
                    'ngay_sinh' => $old['ngay_sinh'] !== '' ? $old['ngay_sinh'] : null,
                    'dien_thoai' => $old['dien_thoai'] !== '' ? $old['dien_thoai'] : null,
                    'lop_id' => $classId,
                ], $editId);
				if ($editId !== null && $studentPassword !== '') {
					$model->setPassword($editId, $studentPassword, false);
				}
                app_flash_set(
                    'ok',
                    $editId !== null
                        ? 'Đã cập nhật sinh viên '.$old['ho_ten'].'.'
                        : 'Đã thêm sinh viên '.$old['ho_ten'].'.'
                );
                app_redirect('student.php'.($editId !== null ? '?edited='.$editId : ''));
            }
        }

        if (isset($_GET['edit'])) {
            $editId = app_doc_id($_GET['edit']);
            $student = $editId === null ? null : $model->get($editId);
            if ($student !== null) {
                $old = [
                    'ma_sv' => $student['ma_sv'],
                    'ho_ten' => $student['ho_ten'],
                    'gioi_tinh' => $student['gioi_tinh'],
                    'ngay_sinh' => $student['ngay_sinh'] ?? '',
                    'dien_thoai' => $student['dien_thoai'] ?? '',
                    'lop_id' => (string)$student['lop_id'],
                ];
            }
        }

        $students = $model->all();
        $classes = $model->classes();
        require __DIR__.'/../views/crud/students.php';
    }

    private function exportStudentsCsv(StudentModel $model): never
    {
        $rows = $this->db->query(
            'SELECT sv.ma_sv, sv.ho_ten, sv.gioi_tinh, sv.ngay_sinh, l.ma_lop, sv.dien_thoai
             FROM sinhvien sv JOIN lop l ON l.id = sv.lop_id
             WHERE sv.deleted_at IS NULL AND l.deleted_at IS NULL
             ORDER BY sv.ma_sv'
        )->fetchAll(PDO::FETCH_ASSOC);

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="sinh-vien.csv"');
        $output = fopen('php://output', 'wb');
        fwrite($output, "\xEF\xBB\xBF");
        fputcsv($output, ['STT', 'Mã SV', 'Họ và tên', 'Giới tính', 'Ngày sinh', 'Mã lớp', 'Điện thoại', 'Ghi chú']);
        foreach ($rows as $index => $row) {
            fputcsv($output, [$index + 1, $row['ma_sv'], $row['ho_ten'], $row['gioi_tinh'], $row['ngay_sinh'] ?? '', $row['ma_lop'], $row['dien_thoai'] ?? '', '']);
        }
        fclose($output);
        exit;
    }

    private function exportStudentsExcel(): never
    {
        $rows = $this->db->query(
            'SELECT sv.ma_sv, sv.ho_ten, sv.gioi_tinh, sv.ngay_sinh, l.ma_lop, sv.dien_thoai
             FROM sinhvien sv JOIN lop l ON l.id = sv.lop_id
             WHERE sv.deleted_at IS NULL AND l.deleted_at IS NULL
             ORDER BY l.ma_lop, sv.ma_sv'
        )->fetchAll(PDO::FETCH_ASSOC);
        $cell = static fn(mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
        header('Content-Disposition: attachment; filename="danh-sach-sinh-vien.xls"');
        echo "\xEF\xBB\xBF";
        echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><style>';
        echo 'body{font-family:Arial,sans-serif;color:#000}table{border-collapse:collapse;width:100%}td,th{border:1px solid #000;padding:6px 8px;font-size:12pt}th{font-weight:700;text-align:center;background:#fff}.title{font-size:18pt;font-weight:700;text-align:center;border:0}.center{text-align:center}.meta{font-weight:700;border:0}.note{border:0;height:18px}';
        echo '</style></head><body><table>';
        echo '<tr><td colspan="8" class="title">TRƯỜNG ĐẠI HỌC TÂY BẮC</td></tr>';
        echo '<tr><td colspan="8" class="title">DANH SÁCH SINH VIÊN</td></tr>';
        echo '<tr><td colspan="8" class="note"></td></tr>';
        echo '<tr><th>STT</th><th>Mã SV</th><th>Họ và tên</th><th>Giới tính</th><th>Ngày sinh</th><th>Mã lớp</th><th>Điện thoại</th><th>Ghi chú</th></tr>';
        foreach ($rows as $index => $row) {
            $birthDate = !empty($row['ngay_sinh']) ? date('d/m/Y', strtotime((string)$row['ngay_sinh'])) : '';
            echo '<tr><td class="center">'.($index + 1).'</td><td>'.$cell($row['ma_sv']).'</td><td>'.$cell($row['ho_ten']).'</td><td>'.$cell($row['gioi_tinh']).'</td><td class="center">'.$cell($birthDate).'</td><td>'.$cell($row['ma_lop']).'</td><td class="center">'.$cell($row['dien_thoai'] ?? '').'</td><td></td></tr>';
        }
        echo '</table></body></html>';
        exit;
    }

    /** @return list<list<string>> */
    private function readHtmlExcelRows(string $path): array
    {
        $html = file_get_contents($path);
        if ($html === false || trim($html) === '') {
            return [];
        }
        $document = new DOMDocument();
        @$document->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($document);
        $rows = [];
        $started = false;
        foreach ($xpath->query('//tr') as $row) {
            $values = [];
            foreach ($xpath->query('./th|./td', $row) as $cell) {
                $values[] = trim(html_entity_decode((string)$cell->textContent, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            }
            if ($values !== [] && $values[0] === 'STT') {
                $started = true;
            }
            if ($started && $values !== []) {
                $rows[] = $values;
            }
        }
        return $rows;
    }

    /** @return list<list<string>> */
    private function readNativeExcelRows(string $path): array
    {
        $script = __DIR__.'/../../tools/read-xls.ps1';
        if (!is_file($script)) {
            return [];
        }
        $descriptors = [1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
        $command = ['powershell.exe', '-NoProfile', '-NonInteractive', '-ExecutionPolicy', 'Bypass', '-File', $script, '-InputPath', $path];
        $process = proc_open($command, $descriptors, $pipes);
        if (!is_resource($process)) {
            return [];
        }
        $output = stream_get_contents($pipes[1]);
        stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);
        if ($exitCode !== 0) {
            return [];
        }
        $rows = json_decode(trim((string)$output), true);
        return is_array($rows) ? $rows : [];
    }

    private function importStudentsCsv(StudentModel $model): never
    {
        $file = $_FILES['student_csv'] ?? null;
        if (!is_array($file) || (int)($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            app_flash_set('error', 'Vui lòng chọn tệp CSV UTF-8 hoặc XLS hợp lệ.');
            app_redirect('student.php');
        }
        $extension = strtolower(pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION));
        $handle = null;
        $inputRows = [];
        if (in_array($extension, ['xls', 'xlsx'], true)) {
            $inputRows = $this->readHtmlExcelRows((string)$file['tmp_name']);
            if ($inputRows === []) {
                $inputRows = $this->readNativeExcelRows((string)$file['tmp_name']);
            }
        } else {
            $handle = fopen((string)$file['tmp_name'], 'rb');
            if ($handle !== false) {
                while (($csvRow = fgetcsv($handle)) !== false) {
                    $inputRows[] = $csvRow;
                }
            }
        }
        if ($inputRows === []) {
            if (is_resource($handle)) {
                fclose($handle);
            }
            app_flash_set('error', 'Không thể đọc tệp CSV/XLS hoặc tệp không có dữ liệu.');
            app_redirect('student.php');
        }

        $normalizeCell = static function (mixed $value): string {
            $value = str_replace("\xC2\xA0", ' ', (string)$value);
            $value = preg_replace('/^\xEF\xBB\xBF/', '', $value) ?? $value;
            return trim(preg_replace('/\s+/u', ' ', $value) ?? $value);
        };
        $headerKey = static function (mixed $value) use ($normalizeCell): string {
            $value = mb_strtolower($normalizeCell($value), 'UTF-8');
            $transliterated = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
            if ($transliterated !== false) {
                $value = strtolower($transliterated);
            }
            return preg_replace('/[^\p{L}\p{N}]+/u', '', $value) ?? $value;
        };
        $newHeaderKeys = array_map($headerKey, ['STT', 'Mã SV', 'Họ và tên', 'Giới tính', 'Ngày sinh', 'Mã lớp', 'Điện thoại', 'Ghi chú']);
        $legacyHeaderKeys = array_map($headerKey, ['STT', 'Mã SV', 'Họ và tên', 'Ngày sinh', 'Lớp SV hiện đang học', 'Điện thoại', 'Ghi chú']);
        $classHeaders = [$newHeaderKeys[5], $legacyHeaderKeys[4]];
        $headerSchema = static function (array $candidate) use ($normalizeCell, $headerKey, $newHeaderKeys, $legacyHeaderKeys, $classHeaders): ?array {
            $keys = array_map($headerKey, array_slice(array_map($normalizeCell, $candidate), 0, 8));
            if (count($keys) >= 8
                && array_slice($keys, 0, 4) === array_slice($newHeaderKeys, 0, 4)
                && ($keys[5] ?? '') !== ''
                && in_array($keys[5], $classHeaders, true)
                && ($keys[4] ?? '') === $newHeaderKeys[4]
                && ($keys[6] ?? '') === $newHeaderKeys[6]
                && ($keys[7] ?? '') === $newHeaderKeys[7]) {
                return ['width' => 8, 'gender' => 3, 'birth' => 4, 'class' => 5, 'phone' => 6];
            }
            if (count($keys) >= 7
                && array_slice($keys, 0, 3) === array_slice($legacyHeaderKeys, 0, 3)
                && ($keys[3] ?? '') === $legacyHeaderKeys[3]
                && in_array($keys[4] ?? '', $classHeaders, true)
                && ($keys[5] ?? '') === $legacyHeaderKeys[5]
                && ($keys[6] ?? '') === $legacyHeaderKeys[6]) {
                return ['width' => 7, 'gender' => null, 'birth' => 3, 'class' => 4, 'phone' => 5];
            }
            return null;
        };
        if (in_array($extension, ['xls', 'xlsx'], true)) {
            $hasHtmlHeader = false;
            foreach ($inputRows as $candidate) {
                if ($headerSchema((array)$candidate) !== null) {
                    $hasHtmlHeader = true;
                    break;
                }
            }
            if (!$hasHtmlHeader) {
                $inputRows = $this->readNativeExcelRows((string)$file['tmp_name']);
            }
        }
        $headerIndex = null;
        $schema = null;
        foreach ($inputRows as $index => $candidate) {
            $candidateSchema = $headerSchema((array)$candidate);
            if ($candidateSchema !== null) {
                $headerIndex = $index;
                $schema = $candidateSchema;
                break;
            }
        }
        if ($headerIndex === null) {
            if (is_resource($handle)) {
                fclose($handle);
            }
            app_flash_set('error', 'Tiêu đề tệp phải đúng theo mẫu sinh viên.');
            app_redirect('student.php');
        }
        $inputRows = array_slice($inputRows, $headerIndex + 1);
        $inputRows = array_map(static function (mixed $row) use ($schema): array {
            $row = array_values((array)$row);
            return count($row) < $schema['width']
                ? array_pad($row, $schema['width'], '')
                : array_slice($row, 0, $schema['width']);
        }, $inputRows);

        $classMap = [];
        foreach ($model->classes() as $class) {
            $classMap[(string)$class['ma_lop']] = (int)$class['id'];
        }
        $seen = [];
        $rows = [];
        $errors = [];
        $line = 1;
        foreach ($inputRows as $values) {
            $line++;
            if ($values === [null] || count(array_filter($values, static fn($value): bool => trim((string)$value) !== '')) === 0) {
                continue;
            }
            if (count($values) !== $schema['width']) {
                $errors[] = "Dòng {$line}: phải có đúng {$schema['width']} cột theo tệp mẫu.";
                continue;
            }
            $values = array_map(static fn($value): string => trim((string)$value), $values);
            $code = $values[1];
            $name = $values[2];
            $gender = $schema['gender'] === null || $values[$schema['gender']] === '' ? 'Nam' : $values[$schema['gender']];
            $birthDate = $values[$schema['birth']];
            $classCode = $values[$schema['class']];
            $phone = $values[$schema['phone']];
            if (!isset($classMap[$classCode])) {
                foreach (array_keys($classMap) as $knownClassCode) {
                    if (str_starts_with($classCode, $knownClassCode.' ')) {
                        $classCode = $knownClassCode;
                        break;
                    }
                }
            }
            if ($code === '' || mb_strlen($code, 'UTF-8') > 20
                || $name === '' || mb_strlen($name, 'UTF-8') > 120
                || !in_array($gender, ['Nam', 'Nữ', 'Khác'], true)
                || !isset($classMap[$classCode])) {
                $errors[] = "Dòng {$line}: mã SV, họ tên, giới tính hoặc mã lớp không hợp lệ.";
                continue;
            }
            if ($phone !== '' && (!preg_match('/^[+0-9(). -]{7,25}$/', $phone) || preg_match_all('/[0-9]/', $phone) < 7)) {
                $errors[] = "Dòng {$line}: số điện thoại không hợp lệ.";
                continue;
            }
            if (ctype_digit($birthDate) && (int)$birthDate > 0 && (int)$birthDate < 100000) {
                $birthDate = (new DateTimeImmutable('1899-12-30'))->modify('+'.(int)$birthDate.' days')->format('Y-m-d');
            }
            if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $birthDate, $dateParts)) {
                $birthDate = sprintf('%04d-%02d-%02d', (int)$dateParts[3], (int)$dateParts[2], (int)$dateParts[1]);
            }
            if ($birthDate !== '') {
                $date = DateTimeImmutable::createFromFormat('!Y-m-d', $birthDate);
                $dateErrors = DateTimeImmutable::getLastErrors();
                if ($date === false || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))) {
                    $errors[] = "Dòng {$line}: ngày sinh phải có dạng YYYY-MM-DD.";
                    continue;
                }
            }
            if (isset($seen[$code])) {
                $errors[] = "Dòng {$line}: mã SV {$code} bị trùng trong tệp.";
                continue;
            }
            $seen[$code] = true;
            $rows[] = [$code, $name, $gender, $birthDate !== '' ? $birthDate : null, $classMap[$classCode], $phone !== '' ? $phone : null];
        }
        if (is_resource($handle)) {
            fclose($handle);
        }

        if ($errors) {
            app_flash_set('error', 'Nhập dữ liệu thất bại: '.implode(' ', $errors));
            app_redirect('student.php');
        }
        if (!$rows) {
            app_flash_set('error', 'Tệp không có dữ liệu để nhập.');
            app_redirect('student.php');
        }

        $existing = $this->db->prepare('SELECT ma_sv FROM sinhvien WHERE ma_sv = :ma_sv');
        $insert = $this->db->prepare(
            'INSERT INTO sinhvien (ma_sv, ho_ten, gioi_tinh, ngay_sinh, dien_thoai, lop_id)
             VALUES (:ma_sv, :ho_ten, :gioi_tinh, :ngay_sinh, :dien_thoai, :lop_id)'
        );
        try {
            $this->db->beginTransaction();
            foreach ($rows as [$code, $name, $gender, $birthDate, $classId, $phone]) {
                $existing->execute(['ma_sv' => $code]);
                if ($existing->fetchColumn() !== false) {
                    throw new RuntimeException("Mã SV {$code} đã tồn tại trong CSDL.");
                }
                $insert->execute([
                    'ma_sv' => $code,
                    'ho_ten' => $name,
                    'gioi_tinh' => $gender,
                    'ngay_sinh' => $birthDate,
                    'dien_thoai' => $phone,
                    'lop_id' => $classId,
                ]);
            }
            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            app_flash_set('error', 'Nhập CSV thất bại: '.$exception->getMessage());
            app_redirect('student.php');
        }
        app_flash_set('ok', 'Đã nhập thành công '.count($rows).' sinh viên từ CSV UTF-8.');
        app_redirect('student.php');
    }

    public function subjects(): void
    {
        (new StudentPortalModel($this->db))->ensureSchema();
        $model = new SubjectModel($this->db);
        $errors = [];
        $editId = null;
        $old = [
            'ma_hp' => '', 'ten_hp' => '', 'so_tin_chi' => '3',
            'hoc_ky' => '1', 'nam_hoc' => date('Y').'-'.(date('Y') + 1),
            'thu' => '1', 'tiet_bat_dau' => '1', 'so_tiet' => '2', 'phong' => '', 'giang_vien' => '',
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!app_csrf_ok($_POST)) {
                app_flash_set('error', 'Phiên làm việc không hợp lệ.');
                app_redirect('subject.php');
            }

            $action = (string)($_POST['action'] ?? 'create');
            if ($action === 'delete') {
                $id = app_doc_id($_POST['id'] ?? null);
                if ($id !== null) {
                    $deleted = $model->delete($id);
                    app_flash_set(
                        $deleted ? 'ok' : 'error',
                        $deleted ? 'Đã xóa học phần.' : 'Không xóa được học phần.'
                    );
                }
                app_redirect('subject.php');
            }

            $editId = $action === 'update' ? app_doc_id($_POST['id'] ?? null) : null;
            $old = [
                'ma_hp' => trim((string)($_POST['ma_hp'] ?? '')),
                'ten_hp' => trim((string)($_POST['ten_hp'] ?? '')),
                'so_tin_chi' => trim((string)($_POST['so_tin_chi'] ?? '')),
                'hoc_ky' => trim((string)($_POST['hoc_ky'] ?? '1')),
                'nam_hoc' => trim((string)($_POST['nam_hoc'] ?? '')),
                'thu' => trim((string)($_POST['thu'] ?? '1')),
                'tiet_bat_dau' => trim((string)($_POST['tiet_bat_dau'] ?? '1')),
                'so_tiet' => trim((string)($_POST['so_tiet'] ?? '2')),
                'phong' => trim((string)($_POST['phong'] ?? '')),
                'giang_vien' => trim((string)($_POST['giang_vien'] ?? '')),
            ];
            $creditCount = filter_var(
                $old['so_tin_chi'],
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1, 'max_range' => 127]]
            );

            if ($old['ma_hp'] === '') {
                $errors[] = 'Vui lòng nhập mã học phần.';
            }
            if ($old['ten_hp'] === '') {
                $errors[] = 'Vui lòng nhập tên học phần.';
            }
            if ($creditCount === false) {
                $errors[] = 'Số tín chỉ phải là số nguyên từ 1 đến 127.';
            }
            $semester = filter_var($old['hoc_ky'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 3]]);
            $weekday = filter_var($old['thu'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 7]]);
            $startPeriod = filter_var($old['tiet_bat_dau'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 20]]);
            $periodCount = filter_var($old['so_tiet'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 8]]);
            if ($semester === false) {
                $errors[] = 'Học kỳ phải từ 1 đến 3.';
            }
            if (!preg_match('/^\d{4}-\d{4}$/', $old['nam_hoc'])) {
                $errors[] = 'Năm học phải có dạng YYYY-YYYY.';
            }
            if ($weekday === false || $startPeriod === false || $periodCount === false) {
                $errors[] = 'Thứ, tiết bắt đầu và số tiết không hợp lệ.';
            }
            if ($old['phong'] === '' || mb_strlen($old['phong']) > 60) {
                $errors[] = 'Vui lòng nhập phòng học, tối đa 60 ký tự.';
            }
            if (mb_strlen($old['giang_vien']) > 120) {
                $errors[] = 'Tên giảng viên không được vượt quá 120 ký tự.';
            }

            if (!$errors) {
                $sql = 'SELECT COUNT(*) FROM hocphan WHERE ma_hp = :ma_hp';
                $params = ['ma_hp' => $old['ma_hp']];
                if ($editId !== null) {
                    $sql .= ' AND id <> :exclude_id';
                    $params['exclude_id'] = $editId;
                }
                $stmt = $this->db->prepare($sql);
                $stmt->execute($params);
                if ((int)$stmt->fetchColumn() > 0) {
                    $errors[] = 'Mã học phần đã tồn tại.';
                }
            }

            if (!$errors) {
                $this->db->beginTransaction();
                try {
                    $model->save([
                        'ma_hp' => $old['ma_hp'],
                        'ten_hp' => $old['ten_hp'],
                        'so_tin_chi' => $creditCount,
                    ], $editId);
                    $savedSubject = $editId !== null ? $model->get($editId) : $model->findByCode($old['ma_hp']);
                    if ($savedSubject !== null) {
                        $scheduleError = $model->saveGlobalSchedule(
                            (int)$savedSubject['id'], (int)$semester, $old['nam_hoc'], (int)$weekday,
                            (int)$startPeriod, (int)$periodCount, $old['phong'], $old['giang_vien'] !== '' ? $old['giang_vien'] : null
                        );
                        if ($scheduleError !== null) {
                            $errors[] = $scheduleError;
                        }
                    }
                    if ($errors) {
                        $this->db->rollBack();
                    } else {
                        $this->db->commit();
                    }
                } catch (Throwable $exception) {
                    if ($this->db->inTransaction()) {
                        $this->db->rollBack();
                    }
                    throw $exception;
                }
                if (!$errors) {
                    app_flash_set(
                        'ok',
                        $editId !== null
                            ? 'Đã cập nhật học phần '.$old['ten_hp'].'.'
                            : 'Đã thêm học phần '.$old['ten_hp'].'.'
                    );
                    app_redirect('subject.php'.($editId !== null ? '?edited='.$editId : ''));
                }
            }
        }

        if (isset($_GET['edit'])) {
            $editId = app_doc_id($_GET['edit']);
            $subject = $editId === null ? null : $model->get($editId);
            if ($subject !== null) {
                $old = [
                    'ma_hp' => $subject['ma_hp'],
                    'ten_hp' => $subject['ten_hp'],
                    'so_tin_chi' => (string)$subject['so_tin_chi'],
                    'hoc_ky' => '1',
                    'nam_hoc' => date('Y').'-'.(date('Y') + 1),
                    'thu' => '1',
                    'tiet_bat_dau' => '1',
                    'so_tiet' => '2',
                    'phong' => '',
                    'giang_vien' => '',
                ];
                $scheduleStmt = $this->db->prepare(
                    'SELECT hoc_ky, nam_hoc, thu, tiet_bat_dau, so_tiet, phong, giang_vien
                     FROM thoi_khoa_bieu WHERE lop_id IS NULL AND hocphan_id = :subject_id
                     ORDER BY nam_hoc DESC, hoc_ky DESC LIMIT 1'
                );
                $scheduleStmt->execute(['subject_id' => $editId]);
                $schedule = $scheduleStmt->fetch();
                if ($schedule !== false) {
                    $old['hoc_ky'] = (string)$schedule['hoc_ky'];
                    $old['nam_hoc'] = (string)$schedule['nam_hoc'];
                    $old['thu'] = (string)$schedule['thu'];
                    $old['tiet_bat_dau'] = (string)$schedule['tiet_bat_dau'];
                    $old['so_tiet'] = (string)$schedule['so_tiet'];
                    $old['phong'] = (string)$schedule['phong'];
                    $old['giang_vien'] = (string)($schedule['giang_vien'] ?? '');
                }
            }
        }

        $subjects = $model->all();
        $lecturers = $model->lecturers();
        require __DIR__.'/../views/crud/subjects.php';
    }

    public function trash(): void
    {
        $studentModel = new StudentModel($this->db);
        $subjectModel = new SubjectModel($this->db);
        $gradeModel = new GradeModel($this->db);
        $classModel = new ClassModel($this->db);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $isAjax = strtolower((string)($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest'
                || str_contains((string)($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
            $respond = function (bool $success, string $message, int $status = 200, array $details = []) use ($isAjax): never {
                if ($isAjax) {
                    http_response_code($status);
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode(
                        array_merge(['success' => $success, 'message' => $message], $details),
                        JSON_UNESCAPED_UNICODE
                    );
                    exit;
                }

                app_flash_set($success ? 'ok' : 'error', $message);
                app_redirect('trash.php');
            };

            if (!app_csrf_ok($_POST)) {
                $respond(false, 'Phiên làm việc không hợp lệ.', 403);
            }

            $action = (string)($_POST['action'] ?? '');
            $id = app_doc_id($_POST['id'] ?? null);
            $permanentActions = [
                'purge_grade' => ['table' => 'diem', 'label' => 'bản ghi điểm'],
                'purge_student' => [
                    'table' => 'sinhvien',
                    'label' => 'sinh viên',
                    'reference' => ['table' => 'diem', 'column' => 'sinhvien_id'],
                ],
                'purge_subject' => [
                    'table' => 'hocphan',
                    'label' => 'học phần',
                    'reference' => ['table' => 'diem', 'column' => 'hocphan_id'],
                ],
                'purge_class' => [
                    'table' => 'lop',
                    'label' => 'lớp học',
                    'reference' => ['table' => 'sinhvien', 'column' => 'lop_id'],
                ],
            ];
            $restoreActions = ['restore_grade', 'restore_student', 'restore_subject', 'restore_class'];
            if ($id === null && (isset($permanentActions[$action]) || in_array($action, $restoreActions, true))) {
                $respond(false, 'Mục cần thao tác không hợp lệ.', 422, ['action' => $action]);
            }

            if (isset($permanentActions[$action])) {
                $config = $permanentActions[$action];
                try {
                    if (isset($config['reference'])) {
                        $reference = $config['reference'];
                        $stmt = $this->db->prepare(
                            'SELECT COUNT(*) FROM '.$reference['table'].' WHERE '.$reference['column'].' = :id'
                        );
                        $stmt->execute(['id' => $id]);
                        if ((int)$stmt->fetchColumn() > 0) {
                            $respond(
                                false,
                                'Không thể xóa vĩnh viễn '.$config['label'].' vì còn dữ liệu liên quan. Hãy xóa dữ liệu liên quan trước.',
                                409,
                                ['action' => $action, 'id' => $id]
                            );
                        }
                    }

                    $stmt = $this->db->prepare(
                        'DELETE FROM '.$config['table'].' WHERE id = :id AND deleted_at IS NOT NULL'
                    );
                    $stmt->execute(['id' => $id]);
                    $deleted = $stmt->rowCount() > 0;
                    $respond(
                        $deleted,
                        $deleted
                            ? 'Đã xóa vĩnh viễn '.$config['label'].'.'
                            : 'Không tìm thấy '.$config['label'].' trong thùng rác.',
                        $deleted ? 200 : 404,
                        ['action' => $action, 'id' => $id]
                    );
                } catch (PDOException $exception) {
                    if (($exception->errorInfo[0] ?? '') !== '23000') {
                        throw $exception;
                    }
                    $respond(
                        false,
                        'Không thể xóa vĩnh viễn vì dữ liệu này còn được mục khác sử dụng.',
                        409,
                        ['action' => $action, 'id' => $id]
                    );
                }
            }

            $restored = false;
            $message = '';
            if ($id !== null && $action === 'restore_grade') {
                $restored = $gradeModel->restore($id);
                $message = $restored ? 'Đã khôi phục điểm.' : 'Không khôi phục được điểm.';
            } elseif ($id !== null && $action === 'restore_student') {
                $restored = $studentModel->restore($id);
                $message = $restored ? 'Đã khôi phục sinh viên.' : 'Không khôi phục được sinh viên.';
            } elseif ($id !== null && $action === 'restore_subject') {
                $restored = $subjectModel->restore($id);
                $message = $restored ? 'Đã khôi phục học phần.' : 'Không khôi phục được học phần.';
            } elseif ($id !== null && $action === 'restore_class') {
                $restored = $classModel->restore($id);
                $message = $restored ? 'Đã khôi phục lớp học.' : 'Không khôi phục được lớp học.';
            } else {
                $respond(false, 'Thao tác không hợp lệ.', 400, ['action' => $action]);
            }
            $respond($restored, $message, $restored ? 200 : 404, ['action' => $action, 'id' => $id]);
        }

        $grades = $this->db->query(
            'SELECT d.id,d.hoc_ky,d.nam_hoc,d.diem_tk,d.trang_thai,sv.ma_sv,sv.ho_ten,hp.ma_hp,hp.ten_hp
             FROM diem d
             JOIN sinhvien sv ON sv.id = d.sinhvien_id
             JOIN hocphan hp ON hp.id = d.hocphan_id
             WHERE d.deleted_at IS NOT NULL
             ORDER BY d.deleted_at DESC'
        )->fetchAll();
        $students = $studentModel->trashed();
        $subjects = $subjectModel->trashed();
        $classes = $classModel->trashed();
        require __DIR__.'/../views/crud/trash.php';
    }
}
