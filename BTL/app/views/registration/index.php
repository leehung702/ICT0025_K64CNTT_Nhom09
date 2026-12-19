<?php
$statusLabels = ['Cho_duyet' => 'Chờ duyệt', 'Da_duyet' => 'Đã duyệt', 'Tu_choi' => 'Từ chối'];
$weekdayLabels = [1 => 'Thứ 2', 2 => 'Thứ 3', 3 => 'Thứ 4', 4 => 'Thứ 5', 5 => 'Thứ 6', 6 => 'Thứ 7', 7 => 'Chủ nhật'];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Duyệt đăng ký học phần</title>
  <link rel="stylesheet" href="<?= app_e(app_url('assets/css/style.css?v=20261218-pagination')) ?>">
  <script src="<?= app_e(app_url('assets/js/action-ui.js?v=20261208-static-page-header')) ?>" defer></script>
</head>
<body>
<?php include_once __DIR__.'/../partials/sidebar.php'; ?>
<main class="wrap">
  <?php if ($flash): ?><div class="alert <?= $flash['loai'] === 'ok' ? 'ok' : 'err' ?>"><?= app_e($flash['noi_dung']) ?></div><?php endif; ?>
  <section class="card">
    <h1>Duyệt đăng ký học phần</h1>
    <p class="muted">Lịch học đã được thiết lập chung cho từng lớp học phần. Quản trị viên chỉ cần kiểm tra thông tin và duyệt đăng ký của sinh viên.</p>
    <form method="get" class="grid">
      <label>Học kỳ<select name="hk"><?php for ($i = 1; $i <= 3; $i++): ?><option value="<?= $i ?>" <?= $semester === $i ? 'selected' : '' ?>>Học kỳ <?= $i ?></option><?php endfor; ?></select></label>
      <label>Năm học<select name="nh" required><?php for ($year = (int)date('Y') - 5; $year <= 2035; $year++): $value = $year.'-'.($year + 1); ?><option value="<?= app_e($value) ?>" <?= $academicYear === $value ? 'selected' : '' ?>><?= app_e($value) ?></option><?php endfor; ?></select></label>
      <label>Lớp học<select name="lop"><option value="">Tất cả lớp</option><?php foreach ($classes as $class): ?><option value="<?= (int)$class['id'] ?>" <?= $classFilter === (int)$class['id'] ? 'selected' : '' ?>><?= app_e($class['ma_lop'].' – '.$class['ten_lop']) ?></option><?php endforeach; ?></select></label>
      <label>Mã sinh viên<input name="ma_sv" list="student-code-options" value="<?= app_e($studentCode) ?>" maxlength="30" placeholder="Gõ để chọn mã sinh viên"><datalist id="student-code-options"><?php foreach ($studentCodes as $studentCodeOption): ?><option value="<?= app_e($studentCodeOption) ?>"></option><?php endforeach; ?></datalist></label>
      <label>Trạng thái<select name="status"><option value="">Tất cả</option><?php foreach ($statusLabels as $key => $label): ?><option value="<?= $key ?>" <?= $statusFilter === $key ? 'selected' : '' ?>><?= $label ?></option><?php endforeach; ?></select></label>
      <div class="actions"><button class="btn primary" type="submit">Lọc danh sách</button></div>
    </form>
  </section>

  <section class="card">
    <h2>Danh sách đăng ký học phần</h2>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Sinh viên</th><th>Lớp</th><th>Học phần</th><th>Lịch học</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
        <tbody>
        <?php if (!$rows): ?><tr><td colspan="6" class="portal-empty">Chưa có đăng ký trong kỳ này.</td></tr><?php endif; ?>
        <?php foreach ($rows as $row): ?>
          <?php
          $status = (string)$row['trang_thai'];
          $hasSchedule = $row['thu'] !== null;
          $period = $hasSchedule ? (int)$row['tiet_bat_dau'].'–'.((int)$row['tiet_bat_dau'] + (int)$row['so_tiet'] - 1) : 'Chưa có';
          ?>
          <tr>
            <td><?= app_e($row['ma_sv'].' – '.$row['ho_ten']) ?></td>
            <td><?= app_e($row['ma_lop']) ?></td>
            <td><?= app_e($row['ma_hp'].' – '.$row['ten_hp']) ?><br><small><?= (int)$row['so_tin_chi'] ?> tín chỉ</small></td>
            <td>
              <?php if ($hasSchedule): ?>
                <strong><?= app_e($weekdayLabels[(int)$row['thu']] ?? 'Chưa có') ?>, tiết <?= app_e($period) ?></strong><br>
                <small>Phòng: <?= app_e($row['phong']) ?><?php if (!empty($row['giang_vien'])): ?> · GV: <?= app_e($row['giang_vien']) ?><?php endif; ?></small>
              <?php else: ?><span class="muted">Chưa có lịch học</span><?php endif; ?>
            </td>
            <td><strong><?= app_e($statusLabels[$status] ?? $status) ?></strong><?php if ($row['ly_do_tu_choi']): ?><br><small><?= app_e($row['ly_do_tu_choi']) ?></small><?php endif; ?></td>
            <td class="ops">
              <?php if ($status !== 'Tu_choi'): ?><form method="post" action="<?= app_e(app_url('admin/registrations.php')) ?>" class="inline"><input type="hidden" name="csrf" value="<?= app_e($csrf) ?>"><input type="hidden" name="action" value="reject"><input type="hidden" name="registration_id" value="<?= (int)$row['id'] ?>"><input name="reason" maxlength="255" placeholder="Lý do từ chối"><button class="btn sm danger" type="submit">Từ chối</button></form><?php endif; ?>
              <?php if ($status !== 'Da_duyet'): ?><form method="post" action="<?= app_e(app_url('admin/registrations.php')) ?>" class="inline"><input type="hidden" name="csrf" value="<?= app_e($csrf) ?>"><input type="hidden" name="action" value="approve"><input type="hidden" name="registration_id" value="<?= (int)$row['id'] ?>"><button class="btn sm success" type="submit">Duyệt</button></form><?php endif; ?>
              <?php if ($status !== 'Cho_duyet'): ?><form method="post" action="<?= app_e(app_url('admin/registrations.php')) ?>" class="inline"><input type="hidden" name="csrf" value="<?= app_e($csrf) ?>"><input type="hidden" name="action" value="reset_status"><input type="hidden" name="registration_id" value="<?= (int)$row['id'] ?>"><button class="btn sm" type="submit">Chờ duyệt lại</button></form><?php endif; ?>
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

