<?php
declare(strict_types=1);
require_once __DIR__.'/../models/ClassModel.php';

class ClassController
{
    public function __construct(private PDO $db)
    {
    }

    public function index(): void
    {
        $model = new ClassModel($this->db);
        $errors = [];
        $editId = null;
        $old = ['ma_lop' => '', 'ten_lop' => '', 'khoa_hoc' => ''];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!app_csrf_ok($_POST)) {
                app_flash_set('error', 'Phiên làm việc không hợp lệ.');
                app_redirect('class.php');
            }

            $action = (string)($_POST['action'] ?? 'create');
            if ($action === 'delete') {
                $id = app_doc_id($_POST['id'] ?? null);
                if ($id === null) {
                    app_flash_set('error', 'Lớp học không hợp lệ.');
                } elseif ($model->studentCount($id) > 0) {
                    app_flash_set('error', 'Không thể xóa lớp đang có sinh viên. Hãy chuyển sinh viên sang lớp khác trước.');
                } else {
                    try {
                        $deleted = $model->delete($id);
                        app_flash_set(
                            $deleted ? 'ok' : 'error',
                            $deleted ? 'Đã xóa lớp học.' : 'Không tìm thấy lớp học để xóa.'
                        );
                    } catch (PDOException $exception) {
                        if (($exception->errorInfo[0] ?? '') !== '23000') {
                            throw $exception;
                        }
                        app_flash_set('error', 'Không thể xóa lớp đang được dữ liệu khác sử dụng.');
                    }
                }
                app_redirect('class.php');
            }

            $editId = $action === 'update' ? app_doc_id($_POST['id'] ?? null) : null;
            $old = [
                'ma_lop' => trim((string)($_POST['ma_lop'] ?? '')),
                'ten_lop' => trim((string)($_POST['ten_lop'] ?? '')),
                'khoa_hoc' => trim((string)($_POST['khoa_hoc'] ?? '')),
            ];
            if ($action === 'update' && $editId === null) {
                $errors[] = 'Lớp học cần cập nhật không hợp lệ.';
            }
            if ($old['ma_lop'] === '' || mb_strlen($old['ma_lop']) > 20) {
                $errors[] = 'Mã lớp là bắt buộc và không được vượt quá 20 ký tự.';
            }
            if ($old['ten_lop'] === '' || mb_strlen($old['ten_lop']) > 100) {
                $errors[] = 'Tên lớp là bắt buộc và không được vượt quá 100 ký tự.';
            }
            if ($old['khoa_hoc'] === '' || mb_strlen($old['khoa_hoc']) > 20) {
                $errors[] = 'Khóa học là bắt buộc và không được vượt quá 20 ký tự.';
            }
            if (!$errors && $model->codeExists($old['ma_lop'], $editId)) {
                $errors[] = 'Mã lớp đã tồn tại.';
            }
            if (!$errors) {
                try {
                    $model->save($old, $editId);
                    app_flash_set('ok', $editId ? 'Đã cập nhật lớp học.' : 'Đã thêm lớp học.');
                    app_redirect('class.php'.($editId !== null ? '?edited='.$editId : ''));
                } catch (PDOException $exception) {
                    if (($exception->errorInfo[0] ?? '') !== '23000') {
                        throw $exception;
                    }
                    $errors[] = 'Mã lớp đã tồn tại hoặc lớp đang được dữ liệu khác sử dụng.';
                }
            }
        }

        if (isset($_GET['edit'])) {
            $editId = app_doc_id($_GET['edit']);
            $class = $editId === null ? null : $model->get($editId);
            if ($class !== null) {
                $old = [
                    'ma_lop' => $class['ma_lop'],
                    'ten_lop' => $class['ten_lop'],
                    'khoa_hoc' => $class['khoa_hoc'],
                ];
            } else {
                $editId = null;
            }
        }

        $classes = $model->all();
        require __DIR__.'/../views/crud/classes.php';
    }
}
