<?php $csrf = app_csrf_token(); $flash = app_flash_get(); ?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Quản lý sinh viên</title>
  <link rel="stylesheet" href="<?= app_e(app_url('assets/css/style.css?v=20261218-pagination')) ?>">
  <script src="<?= app_e(app_url('assets/js/action-ui.js?v=20261212-csv')) ?>" defer></script>
  <script src="<?= app_e(app_url('assets/js/student-import.js?v=20261212-1')) ?>" defer></script>
  <script src="<?= app_e(app_url('assets/js/edit-row-scroll.js?v=20261202-1')) ?>" defer></script>
</head>
<body>
<?php include_once __DIR__.'/../partials/sidebar.php'; ?>
<main class="wrap">
  <?php if ($flash): ?><div class="alert <?= $flash['loai'] === 'ok' ? 'ok' : 'err' ?>" role="status"><?= app_e($flash['noi_dung']) ?></div><?php endif; ?>
  <?php if ($errors): ?><div class="alert err" role="alert"><strong>Có lỗi:</strong><ul><?php foreach ($errors as $message): ?><li><?= app_e($message) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
  <section class="card">
    <div class="actions csv-actions">
      <a class="btn secondary" href="<?= app_e(app_url('admin/students.php?action=export_excel')) ?>">Xuất Excel</a>
      <a class="btn secondary" href="<?= app_e(app_url('admin/students.php?action=export_csv')) ?>">Xuất CSV UTF-8</a>
      <a class="btn" href="<?= app_e(app_url('assets/templates/sinh-vien-mau.xls')) ?>" download>Tải mẫu Excel</a>
      <a class="btn" href="<?= app_e(app_url('assets/templates/sinh-vien-mau.csv')) ?>" download>Tải mẫu CSV</a>
      <form method="post" enctype="multipart/form-data" class="inline">
        <input type="hidden" name="csrf" value="<?= app_e($csrf) ?>">
        <input type="hidden" name="action" value="import_csv">
        <div class="file-drop" data-file-drop>
          <input type="file" name="student_csv" accept=".csv,.xls,.xlsx,text/csv,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required>
          <strong>Kéo file CSV/XLS vào đây</strong>
          <span>hoặc</span>
          <label class="file-picker">Chọn tệp<input type="file" accept=".csv,.xls,.xlsx,text/csv,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" tabindex="-1"></label>
          <small data-file-name>Chưa chọn tệp</small>
        </div>
        <button type="submit" class="btn primary">Nhập CSV/XLS</button>
      </form>
    </div>
    <p class="muted">Tệp CSV phải là UTF-8. Tệp XLS dùng đúng mẫu đã tải xuống; mẫu mới có 8 cột và hệ thống vẫn nhận mẫu 7 cột cũ. Sinh viên mới đăng nhập bằng mã sinh viên ở cả hai ô rồi đổi mật khẩu.</p>
    <h2><?= $editId ? 'Sửa sinh viên' : 'Thêm sinh viên mới' ?></h2>
    <form method="post" class="grid">
      <input type="hidden" name="csrf" value="<?= app_e($csrf) ?>">
      <input type="hidden" name="action" value="<?= $editId ? 'update' : 'create' ?>">
      <?php if ($editId): ?><input type="hidden" name="id" value="<?= (int)$editId ?>"><?php endif; ?>
      <label>Mã sinh viên<input type="text" name="ma_sv" value="<?= app_e($old['ma_sv']) ?>" required></label>
      <label>Họ tên<input type="text" name="ho_ten" value="<?= app_e($old['ho_ten']) ?>" required></label>
      <label>Giới tính<select name="gioi_tinh"><?php foreach (['Nam', 'Nữ', 'Khác'] as $value): ?><option <?= $old['gioi_tinh'] === $value ? 'selected' : '' ?>><?= app_e($value) ?></option><?php endforeach; ?></select></label>
      <label>Ngày sinh<input type="date" name="ngay_sinh" value="<?= app_e($old['ngay_sinh']) ?>"></label>
      <label>Điện thoại<input type="tel" name="dien_thoai" value="<?= app_e($old['dien_thoai']) ?>" placeholder="Ví dụ: 0987654321" maxlength="25"></label>
      <label>Lớp<select name="lop_id" required><option value="">— Chọn lớp —</option><?php foreach ($classes as $class): ?><option value="<?= (int)$class['id'] ?>" <?= (string)$class['id'] === $old['lop_id'] ? 'selected' : '' ?>><?= app_e($class['ma_lop'].' – '.$class['ten_lop']) ?></option><?php endforeach; ?></select></label>
      <label>Mật khẩu quản trị đặt lại<input type="password" name="student_password" minlength="8" autocomplete="new-password" placeholder="<?= $editId ? 'Để trống nếu không đổi' : 'Không bắt buộc' ?>"></label>
      <div class="actions"><button type="submit" class="btn primary"><?= $editId ? 'Lưu thay đổi' : 'Thêm sinh viên' ?></button><?php if ($editId): ?><a class="btn" href="<?= app_e(app_url('admin/students.php')) ?>">Hủy</a><?php endif; ?></div>
    </form>
  </section>
  <section class="card">
    <h2>Danh sách sinh viên</h2>
    <div class="table-wrap"><table><thead><tr><th>STT</th><th>Mã SV</th><th>Họ tên</th><th>Giới tính</th><th>Ngày sinh</th><th>Lớp SV hiện đang học</th><th>Điện thoại</th><th>Mật khẩu</th><th>Thao tác</th></tr></thead><tbody>
    <?php foreach ($students as $index => $student): ?><tr data-row-id="<?= (int)$student['id'] ?>"><td><?= (($pagination['page'] - 1) * $pagination['per_page']) + $index + 1 ?></td><td><?= app_e($student['ma_sv']) ?></td><td><?= app_e($student['ho_ten']) ?></td><td><?= app_e($student['gioi_tinh']) ?></td><td><?= !empty($student['ngay_sinh']) ? app_e(date('d/m/Y', strtotime($student['ngay_sinh']))) : '—' ?></td><td><?= app_e($student['ma_lop']) ?></td><td><?= app_e($student['dien_thoai'] ?? '—') ?></td><td><?= app_e($student['mat_khau_trang_thai']) ?></td><td class="ops"><a class="btn sm" href="<?= app_e(app_url('admin/students.php?edit=' . (int)$student['id'])) ?>">Sửa</a><form method="post" class="inline"><input type="hidden" name="csrf" value="<?= app_e($csrf) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$student['id'] ?>"><button type="submit" class="btn sm danger" data-confirm="Xóa sinh viên này?">Xóa</button></form></td></tr><?php endforeach; ?>
    </tbody></table></div>
    <?php include __DIR__.'/../partials/pagination.php'; ?>
  </section>
</main>
</body>
</html>
