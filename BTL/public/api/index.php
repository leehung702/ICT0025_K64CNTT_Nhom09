<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require_once dirname(__DIR__, 2).'/app/bootstrap.php';
require_once dirname(__DIR__, 2).'/app/models/GradeModel.php';
require_once dirname(__DIR__, 2).'/app/models/StudentModel.php';
require_once dirname(__DIR__, 2).'/app/models/SubjectModel.php';
require_once dirname(__DIR__, 2).'/app/models/ClassModel.php';

function api_json(int $status, array $data): never
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function api_text(array $source, string $key, string $default = ''): string
{
    $value = $source[$key] ?? $default;
    return is_scalar($value) ? trim((string)$value) : '';
}

function api_validation_error(array $errors): never
{
    api_json(422, [
        'success' => false,
        'error' => $errors[0] ?? 'Dữ liệu không hợp lệ.',
        'errors' => $errors,
    ]);
}

function api_page(): int
{
    $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $page === false ? 1 : (int)$page;
}

if (empty($_SESSION['dang_nhap']) || $_SESSION['dang_nhap'] !== true) {
    api_json(401, ['success' => false, 'error' => 'Unauthorized']);
}
if (($_SESSION['vai_tro'] ?? 'admin') !== 'admin') {
    api_json(403, ['success' => false, 'error' => 'Forbidden']);
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = trim(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? '/', '/');
$segments = array_values(array_filter(explode('/', $path), 'strlen'));
$last = $segments[count($segments) - 1] ?? '';
$pathId = ctype_digit($last) ? (int)$last : null;
$id = $pathId ?? app_doc_id($_GET['id'] ?? null);
$resource = strtolower((string)($_GET['resource'] ?? ($pathId !== null
    ? ($segments[count($segments) - 2] ?? '')
    : $last)));
$body = json_decode((string)file_get_contents('php://input'), true);
if (!is_array($body)) {
    $body = $_POST;
}
$id = $id ?? app_doc_id($body['id'] ?? null);
if ($method === 'POST') {
    $id = null;
}

if (str_ends_with(strtolower($path), '/csrf')) {
    api_json(200, ['success' => true, 'csrf' => app_csrf_token()]);
}

try {
    if (in_array($resource, ['grades', 'diem', 'grade'], true) || str_ends_with($resource, 'grades')) {
        $model = new GradeModel($pdo);
        if ($method === 'GET') {
            if ($id) {
                api_json(200, ['success' => true, 'data' => $model->get($id)]);
            }
            $pageData = $model->search([
                    'q' => api_text($_GET, 'q'),
                    'hp' => app_doc_id($_GET['hp'] ?? null),
                    'lop' => app_doc_id($_GET['lop'] ?? null),
                    'xl' => api_text($_GET, 'xl'),
                    'tt' => api_text($_GET, 'tt'),
                    'hk' => $_GET['hk'] ?? '',
                    'nh' => api_text($_GET, 'nh'),
                ], api_page());
            api_json(200, [
                'success' => true,
                'data' => $pageData['rows'],
                'pagination' => [
                    'page' => $pageData['page'],
                    'total_pages' => $pageData['total_pages'],
                    'total_rows' => $pageData['total_rows'],
                ],
            ]);
        }
        if (!app_csrf_ok($body)) {
            api_json(403, ['success' => false, 'error' => 'Invalid CSRF token']);
        }
        if ($method === 'DELETE') {
            if (!$id) {
                api_json(422, ['success' => false, 'error' => 'ID is required']);
            }
            $deleted = $model->delete($id);
            api_json($deleted ? 200 : 409, [
                'success' => $deleted,
                'message' => $deleted ? 'Đã chuyển vào thùng rác' : 'Không thể xóa',
            ]);
        }
        if (!in_array($method, ['POST', 'PUT', 'PATCH'], true)) {
            api_json(405, ['success' => false, 'error' => 'Method not allowed']);
        }

        $existing = null;
        if ($method !== 'POST') {
            if (!$id) {
                api_json(422, ['success' => false, 'error' => 'ID is required']);
            }
            $existing = $model->get($id);
            if ($existing === null || $existing['deleted_at'] !== null) {
                api_json(404, ['success' => false, 'error' => 'Không tìm thấy bản ghi điểm']);
            }
        }

        $studentId = app_doc_id(api_text($body, 'sinhvien_id', (string)($existing['sinhvien_id'] ?? '')));
        $subjectId = app_doc_id(api_text($body, 'hocphan_id', (string)($existing['hocphan_id'] ?? '')));
        $semester = filter_var(
            $body['hoc_ky'] ?? $existing['hoc_ky'] ?? 1,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1, 'max_range' => 3]]
        );
        $academicYear = api_text($body, 'nam_hoc', (string)($existing['nam_hoc'] ?? '2025-2026'));
        [$quarterScore, $quarterError] = $model->parseScore(api_text($body, 'diem_qt'), 'Điểm quá trình');
        [$examScore, $examError] = $model->parseScore(api_text($body, 'diem_thi'), 'Điểm thi');
        $errors = [];

        if ($studentId === null) {
            $errors[] = 'Vui lòng chọn sinh viên hợp lệ.';
        }
        if ($subjectId === null) {
            $errors[] = 'Vui lòng chọn học phần hợp lệ.';
        }
        if ($existing !== null && $studentId !== null && $studentId !== (int)$existing['sinhvien_id']) {
            $errors[] = 'Không thể thay đổi sinh viên khi cập nhật bản ghi điểm.';
        }
        if ($existing !== null && $subjectId !== null && $subjectId !== (int)$existing['hocphan_id']) {
            $errors[] = 'Không thể thay đổi học phần khi cập nhật bản ghi điểm.';
        }
        if ($semester === false) {
            $errors[] = 'Học kỳ phải là số nguyên từ 1 đến 3.';
        }
        if (!preg_match('/^(\d{4})-(\d{4})$/', $academicYear, $yearParts)
            || (int)$yearParts[2] !== (int)$yearParts[1] + 1) {
            $errors[] = 'Năm học phải có dạng hai năm liên tiếp, ví dụ 2025-2026.';
        }
        if ($quarterError !== null) {
            $errors[] = $quarterError;
        }
        if ($examError !== null) {
            $errors[] = $examError;
        }
        if ($quarterError === null && $examError === null && (($quarterScore === null) !== ($examScore === null))) {
            $errors[] = 'Hãy nhập đủ cả điểm quá trình và điểm thi, hoặc để trống cả hai.';
        }

        if (!$errors && $studentId !== null) {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM sinhvien WHERE id = :id AND deleted_at IS NULL');
            $stmt->execute(['id' => $studentId]);
            if (!(int)$stmt->fetchColumn()) {
                $errors[] = 'Sinh viên không tồn tại hoặc đã bị xóa.';
            }
        }
        if (!$errors && $subjectId !== null) {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM hocphan WHERE id = :id AND deleted_at IS NULL');
            $stmt->execute(['id' => $subjectId]);
            if (!(int)$stmt->fetchColumn()) {
                $errors[] = 'Học phần không tồn tại hoặc đã bị xóa.';
            }
        }
        if (!$errors && $studentId !== null && $subjectId !== null && $semester !== false) {
            $duplicate = $model->findDuplicate(
                $studentId,
                $subjectId,
                $semester,
                $academicYear,
                $id
            );
            if ($duplicate !== null) {
                $message = $duplicate['deleted_at'] !== null
                    ? 'Bản ghi này đang nằm trong thùng rác, hãy khôi phục hoặc xóa vĩnh viễn trước.'
                    : 'Sinh viên đã có bản ghi điểm cho học phần, học kỳ và năm học này.';
                api_json(409, ['success' => false, 'error' => $message]);
            }
        }
        if ($errors) {
            api_validation_error($errors);
        }

        $totalScore = $quarterScore === null
            ? null
            : $model->calculate((float)$quarterScore, (float)$examScore);
        $letterGrade = $totalScore === null ? null : $model->grade($totalScore);
        $status = $quarterScore === null ? 'Chua_nhap' : 'Da_nhap';
        if ($method === 'POST') {
            $model->create([
                'sv' => $studentId,
                'hp' => $subjectId,
                'hk' => $semester,
                'nh' => $academicYear,
                'qt' => $quarterScore,
                'thi' => $examScore,
                'tk' => $totalScore,
                'xl' => $letterGrade,
                'tt' => $status,
            ]);
            api_json(201, ['success' => true, 'message' => 'Đã tạo bản ghi điểm']);
        }

        $updated = $model->update($id, [
            'hk' => $semester,
            'nh' => $academicYear,
            'qt' => $quarterScore,
            'thi' => $examScore,
            'tk' => $totalScore,
            'xl' => $letterGrade,
            'tt' => $status,
        ]);
        api_json($updated ? 200 : 409, [
            'success' => $updated,
            'message' => $updated ? 'Đã cập nhật điểm' : 'Điểm đã khóa hoặc không thể cập nhật',
        ]);
    }

    if (in_array($resource, ['students', 'sinhvien'], true)) {
        $model = new StudentModel($pdo);
        if ($method === 'GET') {
            if ($id) {
                api_json(200, ['success' => true, 'data' => $model->get($id)]);
            }
            if (array_key_exists('q', $_GET) || array_key_exists('limit', $_GET)) {
                $limit = filter_var($_GET['limit'] ?? 20, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                if ($limit === false) {
                    api_validation_error(['Giới hạn kết quả phải là số nguyên dương.']);
                }
                api_json(200, [
                    'success' => true,
                    'data' => $model->searchOptions(api_text($_GET, 'q'), min(20, (int)$limit)),
                ]);
            }
            $pageData = $model->all(api_page());
            api_json(200, [
                'success' => true,
                'data' => $pageData['rows'],
                'pagination' => [
                    'page' => $pageData['page'],
                    'total_pages' => $pageData['total_pages'],
                    'total_rows' => $pageData['total_rows'],
                ],
            ]);
        }
        if (!app_csrf_ok($body)) {
            api_json(403, ['success' => false, 'error' => 'Invalid CSRF token']);
        }
        if ($method === 'DELETE') {
            if (!$id) {
                api_json(422, ['success' => false, 'error' => 'ID is required']);
            }
            $deleted = $model->delete($id);
            api_json($deleted ? 200 : 409, [
                'success' => $deleted,
                'message' => $deleted ? 'Đã xóa sinh viên' : 'Không thể xóa sinh viên',
            ]);
        }
        if (!in_array($method, ['POST', 'PUT', 'PATCH'], true)) {
            api_json(405, ['success' => false, 'error' => 'Method not allowed']);
        }

        if ($method !== 'POST') {
            if (!$id) {
                api_json(422, ['success' => false, 'error' => 'ID is required']);
            }
            if ($model->get($id) === null) {
                api_json(404, ['success' => false, 'error' => 'Không tìm thấy sinh viên']);
            }
        }

        $data = [
            'ma_sv' => api_text($body, 'ma_sv'),
            'ho_ten' => api_text($body, 'ho_ten'),
            'gioi_tinh' => api_text($body, 'gioi_tinh', 'Nam'),
            'ngay_sinh' => api_text($body, 'ngay_sinh'),
            'dien_thoai' => api_text($body, 'dien_thoai'),
        ];
        $classId = app_doc_id(api_text($body, 'lop_id'));
        $password = api_text($body, 'student_password');
        $errors = [];

        if ($data['ma_sv'] === '') {
            $errors[] = 'Vui lòng nhập mã sinh viên.';
        } elseif (mb_strlen($data['ma_sv']) > 20) {
            $errors[] = 'Mã sinh viên không được vượt quá 20 ký tự.';
        }
        if ($data['ho_ten'] === '') {
            $errors[] = 'Vui lòng nhập họ tên.';
        } elseif (mb_strlen($data['ho_ten']) > 120) {
            $errors[] = 'Họ tên không được vượt quá 120 ký tự.';
        }
        if (!in_array($data['gioi_tinh'], ['Nam', 'Nữ', 'Khác'], true)) {
            $errors[] = 'Giới tính không hợp lệ.';
        }
        if ($classId === null) {
            $errors[] = 'Vui lòng chọn lớp.';
        }
        if ($data['ngay_sinh'] !== '') {
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $data['ngay_sinh']);
            if ($date === false || $date->format('Y-m-d') !== $data['ngay_sinh']) {
                $errors[] = 'Ngày sinh không hợp lệ.';
            }
        }
        if ($data['dien_thoai'] !== '' && (
            !preg_match('/^[+0-9(). -]{7,25}$/', $data['dien_thoai'])
            || preg_match_all('/[0-9]/', $data['dien_thoai']) < 7
        )) {
            $errors[] = 'Số điện thoại không hợp lệ.';
        }
        if ($password !== '' && mb_strlen($password) < 8) {
            $errors[] = 'Mật khẩu đặt lại phải có ít nhất 8 ký tự.';
        }

        if (!$errors && $classId !== null) {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM lop WHERE id = :id AND deleted_at IS NULL');
            $stmt->execute(['id' => $classId]);
            if (!(int)$stmt->fetchColumn()) {
                $errors[] = 'Lớp không tồn tại hoặc đã bị xóa.';
            }
        }
        if (!$errors) {
            $sql = 'SELECT COUNT(*) FROM sinhvien WHERE ma_sv = :ma_sv';
            $params = ['ma_sv' => $data['ma_sv']];
            if ($id !== null) {
                $sql .= ' AND id <> :exclude_id';
                $params['exclude_id'] = $id;
            }
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            if ((int)$stmt->fetchColumn() > 0) {
                api_json(409, ['success' => false, 'error' => 'Mã sinh viên đã tồn tại.']);
            }
        }
        if ($errors) {
            api_validation_error($errors);
        }

        $data['ngay_sinh'] = $data['ngay_sinh'] !== '' ? $data['ngay_sinh'] : null;
        $data['dien_thoai'] = $data['dien_thoai'] !== '' ? $data['dien_thoai'] : null;
        $data['lop_id'] = $classId;
        $model->save($data, $id, $id === null && $password !== '' ? $password : null);
        if ($id !== null && $password !== '') {
            $model->setPassword($id, $password, false);
        }
        api_json($method === 'POST' ? 201 : 200, ['success' => true, 'message' => 'Đã lưu sinh viên']);
    }

    if (in_array($resource, ['classes', 'class', 'lop'], true)) {
        $model = new ClassModel($pdo);
        if ($method === 'GET') {
            api_json(200, ['success' => true, 'data' => $id ? $model->get($id) : $model->all()]);
        }
        if (!app_csrf_ok($body)) {
            api_json(403, ['success' => false, 'error' => 'Invalid CSRF token']);
        }
        if ($method === 'DELETE') {
            if (!$id) {
                api_json(422, ['success' => false, 'error' => 'ID is required']);
            }
            if ($model->studentCount($id) > 0) {
                api_json(409, ['success' => false, 'error' => 'Không thể xóa lớp đang có sinh viên']);
            }
            $deleted = $model->delete($id);
            api_json($deleted ? 200 : 404, [
                'success' => $deleted,
                'message' => $deleted ? 'Đã xóa lớp học' : 'Không tìm thấy lớp học',
            ]);
        }
        if (!in_array($method, ['POST', 'PUT', 'PATCH'], true)) {
            api_json(405, ['success' => false, 'error' => 'Method not allowed']);
        }
        if ($method !== 'POST' && (!$id || $model->get($id) === null)) {
            api_json(404, ['success' => false, 'error' => 'Không tìm thấy lớp học']);
        }
        $data = [
            'ma_lop' => api_text($body, 'ma_lop'),
            'ten_lop' => api_text($body, 'ten_lop'),
            'khoa_hoc' => api_text($body, 'khoa_hoc'),
        ];
        $errors = [];
        if ($data['ma_lop'] === '' || mb_strlen($data['ma_lop']) > 20) {
            $errors[] = 'Mã lớp là bắt buộc và không được vượt quá 20 ký tự.';
        }
        if ($data['ten_lop'] === '' || mb_strlen($data['ten_lop']) > 100) {
            $errors[] = 'Tên lớp là bắt buộc và không được vượt quá 100 ký tự.';
        }
        if ($data['khoa_hoc'] === '' || mb_strlen($data['khoa_hoc']) > 20) {
            $errors[] = 'Khóa học là bắt buộc và không được vượt quá 20 ký tự.';
        }
        if ($errors) {
            api_validation_error($errors);
        }
        if ($model->codeExists($data['ma_lop'], $id)) {
            api_json(409, ['success' => false, 'error' => 'Mã lớp đã tồn tại']);
        }
        $model->save($data, $id);
        api_json($method === 'POST' ? 201 : 200, ['success' => true, 'message' => 'Đã lưu lớp học']);
    }

    if (in_array($resource, ['subjects', 'hocphan'], true)) {
        $model = new SubjectModel($pdo);
        if ($method === 'GET') {
            if ($id) {
                api_json(200, ['success' => true, 'data' => $model->get($id)]);
            }
            $pageData = $model->all(api_page());
            api_json(200, [
                'success' => true,
                'data' => $pageData['rows'],
                'pagination' => [
                    'page' => $pageData['page'],
                    'total_pages' => $pageData['total_pages'],
                    'total_rows' => $pageData['total_rows'],
                ],
            ]);
        }
        if (!app_csrf_ok($body)) {
            api_json(403, ['success' => false, 'error' => 'Invalid CSRF token']);
        }
        if ($method === 'DELETE') {
            if (!$id) {
                api_json(422, ['success' => false, 'error' => 'ID is required']);
            }
            $deleted = $model->delete($id);
            api_json($deleted ? 200 : 409, [
                'success' => $deleted,
                'message' => $deleted ? 'Đã xóa học phần' : 'Không thể xóa học phần',
            ]);
        }
        if (!in_array($method, ['POST', 'PUT', 'PATCH'], true)) {
            api_json(405, ['success' => false, 'error' => 'Method not allowed']);
        }
        if ($method !== 'POST') {
            if (!$id) {
                api_json(422, ['success' => false, 'error' => 'ID is required']);
            }
            if ($model->get($id) === null) {
                api_json(404, ['success' => false, 'error' => 'Không tìm thấy học phần']);
            }
        }

        $data = [
            'ma_hp' => api_text($body, 'ma_hp'),
            'ten_hp' => api_text($body, 'ten_hp'),
        ];
        $creditCount = filter_var(
            api_text($body, 'so_tin_chi', '3'),
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1, 'max_range' => 127]]
        );
        $errors = [];
        if ($data['ma_hp'] === '') {
            $errors[] = 'Vui lòng nhập mã học phần.';
        } elseif (mb_strlen($data['ma_hp']) > 20) {
            $errors[] = 'Mã học phần không được vượt quá 20 ký tự.';
        }
        if ($data['ten_hp'] === '') {
            $errors[] = 'Vui lòng nhập tên học phần.';
        } elseif (mb_strlen($data['ten_hp']) > 120) {
            $errors[] = 'Tên học phần không được vượt quá 120 ký tự.';
        }
        if ($creditCount === false) {
            $errors[] = 'Số tín chỉ phải là số nguyên từ 1 đến 127.';
        }
        if ($errors) {
            api_validation_error($errors);
        }
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM hocphan WHERE ma_hp = :ma_hp'.($id !== null ? ' AND id <> :exclude_id' : ''));
        $params = ['ma_hp' => $data['ma_hp']];
        if ($id !== null) {
            $params['exclude_id'] = $id;
        }
        $stmt->execute($params);
        if ((int)$stmt->fetchColumn() > 0) {
            api_json(409, ['success' => false, 'error' => 'Mã học phần đã tồn tại.']);
        }
        $data['so_tin_chi'] = $creditCount;
        $model->save($data, $id);
        api_json($method === 'POST' ? 201 : 200, ['success' => true, 'message' => 'Đã lưu học phần']);
    }

    api_json(404, ['success' => false, 'error' => 'API resource not found']);
} catch (PDOException $exception) {
    if (($exception->errorInfo[0] ?? (string)$exception->getCode()) === '23000') {
        api_json(409, ['success' => false, 'error' => 'Dữ liệu xung đột với bản ghi đã tồn tại.']);
    }
    api_json(500, ['success' => false, 'error' => 'Server error']);
} catch (Throwable $exception) {
    api_json(500, ['success' => false, 'error' => 'Server error']);
}
