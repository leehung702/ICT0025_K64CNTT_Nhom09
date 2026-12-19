<?php $csrf = app_csrf_token(); $flash = app_flash_get(); ?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Thêm lớp học</title>
  <link rel="stylesheet" href="<?= app_e(app_url('assets/css/style.css?v=20261208-static-page-header')) ?>">
  <script src="<?= app_e(app_url('assets/js/action-ui.js?v=20261208-static-page-header')) ?>" defer></script>
  <script src="<?= app_e(app_url('assets/js/edit-row-scroll.js?v=20261202-1')) ?>" defer></script>
</head>
<body>
<?php include_once __DIR__.'/../partials/sidebar.php'; ?>
<main class="wrap">
  <?php if ($flash): ?>
    <div class="alert <?= $flash['loai'] === 'ok' ? 'ok' : 'err' ?>"><?= app_e($flash['noi_dung']) ?></div>
  <?php endif; ?>
  <?php if ($errors): ?>
    <div class="alert err" role="alert">
      <ul><?php foreach ($errors as $error): ?><li><?= app_e($error) ?></li><?php endforeach; ?></ul>
    </div>
  <?php endif; ?>

  <section class="card">
    <h2><?= $editId ? 'Sửa lớp học' : 'Thêm lớp học mới' ?></h2>
    <form method="post" class="grid">
      <input type="hidden" name="csrf" value="<?= app_e($csrf) ?>">
      <input type="hidden" name="action" value="<?= $editId ? 'update' : 'create' ?>">
      <?php if ($editId): ?><input type="hidden" name="id" value="<?= app_e($editId) ?>"><?php endif; ?>
      <label>Mã lớp<input name="ma_lop" value="<?= app_e($old['ma_lop']) ?>" maxlength="20" placeholder="Ví dụ: CNTT03" required></label>
      <label>Tên lớp<input name="ten_lop" value="<?= app_e($old['ten_lop']) ?>" maxlength="100" placeholder="Ví dụ: Công nghệ thông tin 03" required></label>
      <label>Khóa học<input name="khoa_hoc" value="<?= app_e($old['khoa_hoc']) ?>" maxlength="20" placeholder="Ví dụ: K64" required></label>
      <div class="actions">
        <button type="submit" class="btn primary"><?= $editId ? 'Lưu thay đổi' : 'Thêm lớp học' ?></button>
        <?php if ($editId): ?><a class="btn" href="<?= app_e(app_url('admin/classes.php')) ?>">Hủy</a><?php endif; ?>
      </div>
    </form>
  </section>

  <section class="card">
    <h2>Danh sách lớp học</h2>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Mã lớp</th><th>Tên lớp</th><th>Khóa học</th><th>Số sinh viên</th><th>Thao tác</th></tr></thead>
        <tbody>
        <?php foreach ($classes as $class): ?>
          <tr data-row-id="<?= app_e($class['id']) ?>">
            <td><?= app_e($class['ma_lop']) ?></td>
            <td><?= app_e($class['ten_lop']) ?></td>
            <td><?= app_e($class['khoa_hoc']) ?></td>
            <td><?= app_e($class['so_sinh_vien']) ?></td>
            <td class="ops">
              <a class="btn sm" href="<?= app_e(app_url('admin/classes.php?edit=' . (int)$class['id'])) ?>">Sửa</a>
              <form method="post" class="inline">
                <input type="hidden" name="csrf" value="<?= app_e($csrf) ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= app_e($class['id']) ?>">
                <button type="submit" class="btn sm danger" data-confirm="Xóa lớp học này? Chỉ lớp chưa có sinh viên mới có thể xóa.">Xóa</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
</main>
</body>
</html>
