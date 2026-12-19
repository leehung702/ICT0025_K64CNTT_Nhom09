<?php $csrf = app_csrf_token(); $flash = app_flash_get(); ?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Thêm học phần</title>
  <link rel="stylesheet" href="<?= app_e(app_url('assets/css/style.css?v=20261218-pagination')) ?>">
  <script src="<?= app_e(app_url('assets/js/action-ui.js?v=20261208-static-page-header')) ?>" defer></script>
  <script src="<?= app_e(app_url('assets/js/edit-row-scroll.js?v=20261202-1')) ?>" defer></script>
</head>
<body>
<?php include_once __DIR__.'/../partials/sidebar.php'; ?>
<main class="wrap">
  <?php if ($flash): ?><div class="alert <?= $flash['loai'] === 'ok' ? 'ok' : 'err' ?>"><?= app_e($flash['noi_dung']) ?></div><?php endif; ?>
  <?php if ($errors): ?><div class="alert err"><ul><?php foreach ($errors as $message): ?><li><?= app_e($message) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
  <section class="card">
    <h2><?= $editId ? 'Sửa học phần' : 'Thêm học phần mới' ?></h2>
    <p class="muted">Nhập thông tin học phần và lịch học dùng chung cho sinh viên đăng ký.</p>
    <form method="post" class="grid">
      <input type="hidden" name="csrf" value="<?= app_e($csrf) ?>">
      <input type="hidden" name="action" value="<?= $editId ? 'update' : 'create' ?>">
      <?php if ($editId): ?><input type="hidden" name="id" value="<?= (int)$editId ?>"><?php endif; ?>
      <label>Mã học phần<input name="ma_hp" value="<?= app_e($old['ma_hp']) ?>" placeholder="Ví dụ: WEB101" required></label>
      <label>Tên học phần<input name="ten_hp" value="<?= app_e($old['ten_hp']) ?>" placeholder="Ví dụ: Thiết kế Web" required></label>
      <label>Số tín chỉ<input name="so_tin_chi" value="<?= app_e($old['so_tin_chi']) ?>" placeholder="Ví dụ: 3" required></label>
      <label>Học kỳ<select name="hoc_ky"><?php for ($i = 1; $i <= 3; $i++): ?><option value="<?= $i ?>" <?= $old['hoc_ky'] === (string)$i ? 'selected' : '' ?>>Học kỳ <?= $i ?></option><?php endfor; ?></select></label>
      <label>Năm học<select name="nam_hoc" required><?php $selectedYear = (string)$old['nam_hoc']; for ($year = (int)date('Y') - 5; $year <= 2035; $year++): $value = $year.'-'.($year + 1); ?><option value="<?= app_e($value) ?>" <?= $selectedYear === $value ? 'selected' : '' ?>><?= app_e($value) ?></option><?php endfor; ?></select></label>
      <label>Thứ<select name="thu"><?php for ($i = 1; $i <= 7; $i++): ?><option value="<?= $i ?>" <?= $old['thu'] === (string)$i ? 'selected' : '' ?>><?= $i === 7 ? 'Chủ nhật' : 'Thứ '.($i + 1) ?></option><?php endfor; ?></select></label>
      <label>Tiết bắt đầu<input type="number" name="tiet_bat_dau" min="1" max="20" value="<?= app_e($old['tiet_bat_dau']) ?>" required></label>
      <label>Số tiết<input type="number" name="so_tiet" min="1" max="8" value="<?= app_e($old['so_tiet']) ?>" required></label>
      <label>Phòng<input name="phong" value="<?= app_e($old['phong']) ?>" maxlength="60" placeholder="Ví dụ: D101" required></label>
      <label>Giảng viên<input name="giang_vien" list="lecturer-options" value="<?= app_e($old['giang_vien']) ?>" maxlength="120" placeholder="Ví dụ: Nguyễn Văn A"></label>
      <datalist id="lecturer-options"><?php foreach ($lecturers as $lecturer): ?><option value="<?= app_e($lecturer) ?>"><?php endforeach; ?></datalist>
      <div class="actions">
        <button class="btn primary"><?= $editId ? 'Lưu thay đổi' : 'Thêm học phần' ?></button>
        <?php if ($editId): ?><a class="btn" href="<?= app_e(app_url('admin/subjects.php')) ?>">Hủy</a><?php endif; ?>
      </div>
    </form>
  </section>
  <section class="card">
    <h2>Danh sách học phần</h2>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Mã HP</th><th>Tên học phần</th><th>Số tín chỉ</th><th>Lịch học</th><th>Thao tác</th></tr></thead>
        <tbody>
        <?php foreach ($subjects as $subject): ?>
          <tr data-row-id="<?= app_e($subject['id']) ?>">
            <td><?= app_e($subject['ma_hp']) ?></td>
            <td><?= app_e($subject['ten_hp']) ?></td>
            <td><?= app_e($subject['so_tin_chi']) ?></td>
            <td>
              <?php if ($subject['thu'] !== null): ?>
                <?= app_e($subject['nam_hoc']) ?> · <?= app_e((int)$subject['thu'] === 7 ? 'Chủ nhật' : 'Thứ '.((int)$subject['thu'] + 1)) ?>
                · tiết <?= app_e((int)$subject['tiet_bat_dau'].'–'.((int)$subject['tiet_bat_dau'] + (int)$subject['so_tiet'] - 1)) ?><br>
                <small><?= app_e($subject['phong']) ?><?php if (!empty($subject['giang_vien'])): ?> · <?= app_e($subject['giang_vien']) ?><?php endif; ?></small>
              <?php else: ?>
                <span class="muted">Chưa có lịch</span>
              <?php endif; ?>
            </td>
            <td class="ops">
              <a class="btn sm" href="<?= app_e(app_url('admin/subjects.php?edit='.(int)$subject['id'])) ?>">Sửa</a>
              <form method="post" class="inline">
                <input type="hidden" name="csrf" value="<?= app_e($csrf) ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int)$subject['id'] ?>">
                <button class="btn sm danger" data-confirm="Xóa học phần này?">Xóa</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php include __DIR__.'/../partials/pagination.php'; ?>
  </section>
</main>
</body>
</html>
