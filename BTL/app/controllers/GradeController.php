<?php
declare(strict_types=1);
require_once __DIR__.'/../models/GradeModel.php';

class GradeController
{
    private PDO $db;
    private GradeModel $model;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->model = new GradeModel($db);
    }

    public function index(): void
    {
        $errors = [];
        $old = [
            'sinhvien_id' => '',
            'hocphan_id' => '',
            'hoc_ky' => '1',
            'nam_hoc' => '2025-2026',
            'diem_qt' => '',
            'diem_thi' => '',
        ];
        $editId = null;
        $editRow = null;
        $editOld = ['hoc_ky' => '1', 'nam_hoc' => '2025-2026', 'diem_qt' => '', 'diem_thi' => ''];

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && !app_csrf_ok($_POST)) {
            app_flash_set('error', 'Phiên làm việc không hợp lệ, vui lòng thử lại.');
            app_redirect('index.php');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = (string)($_POST['action'] ?? '');
            if ($action === 'create') {
                $old = [
                    'sinhvien_id' => (string)($_POST['sinhvien_id'] ?? ''),
                    'hocphan_id' => (string)($_POST['hocphan_id'] ?? ''),
                    'hoc_ky' => (string)($_POST['hoc_ky'] ?? '1'),
                    'nam_hoc' => (string)($_POST['nam_hoc'] ?? '2025-2026'),
                    'diem_qt' => (string)($_POST['diem_qt'] ?? ''),
                    'diem_thi' => (string)($_POST['diem_thi'] ?? ''),
                ];
                $studentId = app_doc_id($old['sinhvien_id']);
                $subjectId = app_doc_id($old['hocphan_id']);
                $semester = filter_var($old['hoc_ky'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 3]]);

                if (!$studentId) {
                    $errors[] = 'Vui lòng chọn sinh viên.';
                }
                if (!$subjectId) {
                    $errors[] = 'Vui lòng chọn học phần.';
                }
                if ($semester === false) {
                    $errors[] = 'Học kỳ không hợp lệ.';
                }
                if (!preg_match('/^\d{4}-\d{4}$/', $old['nam_hoc'])) {
                    $errors[] = 'Năm học không hợp lệ (ví dụ 2025-2026).';
                }

                [$quarterScore, $quarterError] = $this->model->parseScore(trim($old['diem_qt']), 'Điểm quá trình');
                [$examScore, $examError] = $this->model->parseScore(trim($old['diem_thi']), 'Điểm thi');
                if ($quarterError) {
                    $errors[] = $quarterError;
                }
                if ($examError) {
                    $errors[] = $examError;
                }
                if (!$quarterError && !$examError && (($quarterScore === null) !== ($examScore === null))) {
                    $errors[] = 'Hãy nhập đủ cả điểm quá trình và điểm thi, hoặc để trống cả hai.';
                }

                if (!$errors) {
                    $stmt = $this->db->prepare('SELECT COUNT(*) FROM sinhvien WHERE id = :id AND deleted_at IS NULL');
                    $stmt->execute(['id' => $studentId]);
                    if (!(int)$stmt->fetchColumn()) {
                        $errors[] = 'Sinh viên không tồn tại.';
                    }

                    $stmt = $this->db->prepare('SELECT COUNT(*) FROM hocphan WHERE id = :id AND deleted_at IS NULL');
                    $stmt->execute(['id' => $subjectId]);
                    if (!(int)$stmt->fetchColumn()) {
                        $errors[] = 'Học phần không tồn tại.';
                    }
                }

                if (!$errors) {
                    $duplicate = $this->model->findDuplicate($studentId, $subjectId, $semester, $old['nam_hoc']);
                    if ($duplicate !== null) {
                        $errors[] = $this->duplicateMessage($duplicate);
                    }
                }

                if (!$errors) {
                    $totalScore = $quarterScore === null
                        ? null
                        : $this->model->calculate((float)$quarterScore, (float)$examScore);
                    $letterGrade = $totalScore === null ? null : $this->model->grade($totalScore);
                    $status = $quarterScore === null ? 'Chua_nhap' : 'Da_nhap';
                    $this->model->create([
                        'sv' => $studentId,
                        'hp' => $subjectId,
                        'hk' => $semester,
                        'nh' => $old['nam_hoc'],
                        'qt' => $quarterScore,
                        'thi' => $examScore,
                        'tk' => $totalScore,
                        'xl' => $letterGrade,
                        'tt' => $status,
                    ]);
                    app_flash_set(
                        'ok',
                        $totalScore === null
                            ? 'Đã tạo bản ghi ở trạng thái Chưa nhập.'
                            : 'Đã lưu điểm. Tổng kết '.number_format($totalScore, 2, '.', '').', xếp loại '.$letterGrade.'.'
                    );
                    app_redirect('index.php');
                }
            } elseif (in_array($action, ['update', 'lock', 'delete'], true)) {
                $id = app_doc_id($_POST['id'] ?? null);
                if ($action === 'update') {
                    $editId = $id;
                    $row = $id === null ? null : $this->model->get($id);
                    if ($row !== null && $row['trang_thai'] !== 'Da_khoa') {
                        [$quarterScore, $quarterError] = $this->model->parseScore(
                            trim((string)($_POST['diem_qt'] ?? '')),
                            'Điểm quá trình'
                        );
                        [$examScore, $examError] = $this->model->parseScore(
                            trim((string)($_POST['diem_thi'] ?? '')),
                            'Điểm thi'
                        );
                        $semester = filter_var(
                            $_POST['hoc_ky'] ?? '',
                            FILTER_VALIDATE_INT,
                            ['options' => ['min_range' => 1, 'max_range' => 3]]
                        );
                        $academicYear = (string)($_POST['nam_hoc'] ?? '');
                        $editOld = [
                            'hoc_ky' => (string)($_POST['hoc_ky'] ?? '1'),
                            'nam_hoc' => $academicYear,
                            'diem_qt' => (string)($_POST['diem_qt'] ?? ''),
                            'diem_thi' => (string)($_POST['diem_thi'] ?? ''),
                        ];

                        if ($quarterError) {
                            $errors[] = $quarterError;
                        }
                        if ($examError) {
                            $errors[] = $examError;
                        }
                        if (!$quarterError && !$examError && (($quarterScore === null) !== ($examScore === null))) {
                            $errors[] = 'Hãy nhập đủ cả điểm quá trình và điểm thi, hoặc để trống cả hai.';
                        }
                        if ($semester === false) {
                            $errors[] = 'Học kỳ không hợp lệ.';
                        }
                        if (!preg_match('/^\d{4}-\d{4}$/', $academicYear)) {
                            $errors[] = 'Năm học không hợp lệ.';
                        }

                        if (!$errors) {
                            $duplicate = $this->model->findDuplicate(
                                (int)$row['sinhvien_id'],
                                (int)$row['hocphan_id'],
                                $semester,
                                $academicYear,
                                $id
                            );
                            if ($duplicate !== null) {
                                $errors[] = $this->duplicateMessage($duplicate);
                            }
                        }

                        if (!$errors) {
                            $totalScore = $quarterScore === null
                                ? null
                                : $this->model->calculate((float)$quarterScore, (float)$examScore);
                            $letterGrade = $totalScore === null ? null : $this->model->grade($totalScore);
                            try {
                                $updated = $this->model->update($id, [
                                    'hk' => $semester,
                                    'nh' => $academicYear,
                                    'qt' => $quarterScore,
                                    'thi' => $examScore,
                                    'tk' => $totalScore,
                                    'xl' => $letterGrade,
                                    'tt' => $quarterScore === null ? 'Chua_nhap' : 'Da_nhap',
                                ]);
                            } catch (PDOException $exception) {
                                if (($exception->errorInfo[0] ?? '') !== '23000') {
                                    throw $exception;
                                }
                                $errors[] = 'Bản ghi này đang nằm trong thùng rác, hãy khôi phục hoặc xóa vĩnh viễn trước.';
                                $updated = false;
                            }

                            if (!$errors) {
                                app_flash_set($updated ? 'ok' : 'error', $updated ? 'Đã cập nhật điểm.' : 'Không cập nhật được điểm.');
                                app_redirect($updated ? 'index.php?edited='.$id : 'index.php');
                            }
                        }
                        $editRow = $row;
                    } elseif ($row === null) {
                        app_flash_set('error', 'Không tìm thấy bản ghi điểm.');
                        app_redirect('index.php');
                    } else {
                        app_flash_set('error', 'Điểm đã khóa, không được sửa.');
                        app_redirect('index.php');
                    }
                }

                if ($action === 'lock') {
                    $locked = $this->model->lock((int)$id);
                    app_flash_set(
                        $locked ? 'ok' : 'error',
                        $locked ? 'Đã khóa điểm.' : 'Không khóa được điểm: chỉ khóa được điểm ở trạng thái Đã nhập.'
                    );
                }
                if ($action === 'delete') {
                    $deleted = $this->model->delete((int)$id);
                    app_flash_set(
                        $deleted ? 'ok' : 'error',
                        $deleted
                            ? 'Đã chuyển bản ghi điểm vào Thùng rác.'
                            : 'Không xóa được: bản ghi không tồn tại, đã khóa hoặc đã được xóa.'
                    );
                }
                if ($action === 'lock' || $action === 'delete') {
                    app_redirect('index.php');
                }
            }
        }

        if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['edit']) && !$editRow) {
            $id = app_doc_id($_GET['edit']);
            $row = $id === null ? null : $this->model->get($id);
            if (!$row) {
                app_flash_set('error', 'Không tìm thấy bản ghi điểm cần sửa.');
                app_redirect('index.php');
            }
            if ($row['trang_thai'] === 'Da_khoa') {
                app_flash_set('error', 'Điểm đã khóa, không được sửa.');
                app_redirect('index.php');
            }
            $editId = $id;
            $editRow = $row;
            $editOld = [
                'hoc_ky' => (string)$row['hoc_ky'],
                'nam_hoc' => (string)$row['nam_hoc'],
                'diem_qt' => $row['diem_qt'] === null ? '' : number_format((float)$row['diem_qt'], 2, '.', ''),
                'diem_thi' => $row['diem_thi'] === null ? '' : number_format((float)$row['diem_thi'], 2, '.', ''),
            ];
        }

        $filters = [
            'q' => (string)($_GET['q'] ?? ''),
            'hp' => app_doc_id($_GET['hp'] ?? null),
            'lop' => app_doc_id($_GET['lop'] ?? null),
            'xl' => (string)($_GET['xl'] ?? ''),
            'tt' => (string)($_GET['tt'] ?? ''),
            'hk' => filter_var($_GET['hk'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 3]]),
            'nh' => (string)($_GET['nh'] ?? ''),
        ];
        if (!preg_match('/^\d{4}-\d{4}$/', $filters['nh'])) {
            $filters['nh'] = '';
        }
        if (!in_array($filters['xl'], XEP_LOAI, true) && $filters['xl'] !== '' && $filters['xl'] !== 'CHUA') {
            $filters['xl'] = '';
        }
        if (!array_key_exists($filters['tt'], TRANG_THAI)) {
            $filters['tt'] = '';
        }

        $requestedPage = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $pageData = $this->model->search($filters, $requestedPage === false ? 1 : (int)$requestedPage);
        $rows = $pageData['rows'];
        $pagination = $pageData;
        $paginationUrl = 'admin/grades.php';
        $statistics = $this->model->statistics($filters);
        $dtb = $statistics['average'];
        $dtbtc = $statistics['weighted_average'];
        $options = $this->model->options();
        $selectedStudentId = app_doc_id($old['sinhvien_id']);
        $selectedStudent = $selectedStudentId === null ? null : $this->model->studentOption($selectedStudentId);
        require __DIR__.'/../views/grade/index.php';
    }

    private function duplicateMessage(array $duplicate): string
    {
        if ($duplicate['deleted_at'] !== null) {
            return 'Bản ghi này đang nằm trong thùng rác, hãy khôi phục hoặc xóa vĩnh viễn trước.';
        }

        return 'Sinh viên đã có bản ghi điểm cho học phần, học kỳ và năm học này.';
    }
}
