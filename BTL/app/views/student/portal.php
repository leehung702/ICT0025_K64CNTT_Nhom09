<?php
$weekdayLabels = [1 => 'Thứ 2', 2 => 'Thứ 3', 3 => 'Thứ 4', 4 => 'Thứ 5', 5 => 'Thứ 6', 6 => 'Thứ 7', 7 => 'Chủ nhật'];
$gradeStatusLabels = ['Chua_nhap' => 'Chưa nhập', 'Da_nhap' => 'Đã nhập', 'Da_khoa' => 'Đã khóa'];
$registrationStatusLabels = ['Cho_duyet' => 'Chờ duyệt', 'Da_duyet' => 'Đã duyệt', 'Tu_choi' => 'Từ chối'];
$gradedResults = array_values(array_filter($results, static fn(array $row): bool => $row['diem_tk'] !== null));
$gradePointMap = ['A' => 4, 'B' => 3, 'C' => 2, 'D' => 1, 'F' => 0];
$studiedCredits = array_sum(array_map(static fn(array $row): int => (int)$row['so_tin_chi'], $gradedResults));
$accumulatedCredits = array_sum(array_map(
    static fn(array $row): int => (isset($row['xep_loai']) && in_array($row['xep_loai'], ['A', 'B', 'C', 'D'], true)) ? (int)$row['so_tin_chi'] : 0,
    $gradedResults
));
$averageScore = $studiedCredits > 0
    ? array_sum(array_map(static fn(array $row): float => (float)$row['diem_tk'] * (int)$row['so_tin_chi'], $gradedResults)) / $studiedCredits
    : null;
$averageScore4 = $studiedCredits > 0
    ? array_sum(array_map(static fn(array $row): float => (float)($gradePointMap[$row['xep_loai']] ?? 0) * (int)$row['so_tin_chi'], $gradedResults)) / $studiedCredits
    : null;
$classify10 = static function (?float $score): string {
    if ($score === null) return '—';
    return $score >= 8.5 ? 'Xuất sắc' : ($score >= 7 ? 'Giỏi' : ($score >= 5.5 ? 'Khá' : ($score >= 4 ? 'Trung bình' : 'Yếu')));
};
$classify4 = static function (?float $score): string {
    if ($score === null) return '—';
    return $score >= 3.6 ? 'Xuất sắc' : ($score >= 3.2 ? 'Giỏi' : ($score >= 2.5 ? 'Khá' : ($score >= 2 ? 'Trung bình' : 'Yếu')));
};
$resultYears = [];
for ($year = (int)date('Y') - 5; $year <= 2035; $year++) {
    $resultYears[] = $year.'-'.($year + 1);
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Cổng sinh viên - <?= app_e($student['ho_ten']) ?></title>
  <link rel="stylesheet" href="<?= app_e(app_url('assets/css/style.css?v=20261209-results-layout')) ?>">
  <script src="<?= app_e(app_url('assets/js/action-ui.js?v=20261208-student-portal')) ?>" defer></script>
</head>
<body class="student-portal">
<?php include __DIR__.'/../partials/school-header.php'; ?>
<aside class="student-portal-nav">
  <button class="sidebar-toggle student-sidebar-toggle" type="button" aria-label="Thu gọn thanh điều hướng" title="Thu gọn thanh điều hướng" aria-expanded="true">
    <svg class="sidebar-toggle-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m15 18-6-6 6-6"/></svg>
  </button>
  <a class="student-sidebar-brand" href="<?= app_e(app_url('student/portal.php')) ?>" aria-label="Trang sinh viên">
    <img src="<?= app_e(app_url('assets/images/image-20200422095507-1.png?v=20261208-logo')) ?>" alt="">
    <span>Cổng<br>sinh viên</span>
  </a>
  <div class="student-nav-profile">
    <span class="student-nav-kicker">Cổng sinh viên</span>
    <strong><?= app_e($student['ho_ten']) ?></strong>
    <span><?= app_e($student['ma_sv']) ?> · <?= app_e($student['ma_lop']) ?></span>
  </div>
  <?php $studentNavIcons = [
    'results' => '<path d="M3 3v18h18"/><path d="m19 9-5 5-4-4-3 3"/>',
    'profile' => '<path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="10" cy="7" r="4"/><path d="M19 8v6m3-3h-6"/>',
    'schedule' => '<rect x="3" y="4" width="18" height="17" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/><path d="M8 14h.01M12 14h.01M16 14h.01M8 18h.01M12 18h.01"/>',
    'subjects' => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/>',
    'registration' => '<path d="M4 4h16v16H4z"/><path d="M8 2v4M16 2v4M8 12h8M12 8v8"/>',
  ]; ?>
  <nav aria-label="Chức năng sinh viên">
    <?php foreach ($sections as $key => $label): ?>
      <?php if ($key === 'home') { continue; } ?>
      <a class="student-nav-link <?= $section === $key ? 'active' : '' ?>" href="<?= app_e(app_url('student/portal.php?section=' . rawurlencode($key))) ?>" <?= $section === $key ? 'aria-current="page"' : '' ?>>
        <svg class="student-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><?= $studentNavIcons[$key] ?></svg>
        <span><?= app_e($label) ?></span>
      </a>
    <?php endforeach; ?>
  </nav>
  <form method="post" action="<?= app_e(app_url('auth/logout.php')) ?>" class="student-logout-form">
    <input type="hidden" name="csrf" value="<?= app_e(app_csrf_token()) ?>">
    <button class="student-logout" type="submit">
      <svg class="student-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M10 17l5-5-5-5"/><path d="M15 12H3"/><path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/></svg>
      <span>Đăng xuất</span>
    </button>
  </form>
</aside>

<main class="wrap student-portal-main">
  <header class="student-page-heading">
    <div>
      <span class="hero-eyebrow">Sinh viên · <?= app_e($student['ma_sv']) ?></span>
      <h1><?= app_e($sections[$section]) ?></h1>
      <p><?= app_e($student['ho_ten']) ?> · <?= app_e($student['ten_lop']) ?> · <?= app_e($student['khoa_hoc']) ?></p>
    </div>
  </header>

  <?php if ($flash): ?>
    <div class="alert <?= $flash['loai'] === 'ok' ? 'ok' : 'err' ?>" role="status"><?= app_e($flash['noi_dung']) ?></div>
  <?php endif; ?>
  <?php if (!empty($_SESSION['must_change_password'])): ?>
    <div class="alert err" role="alert">Đây là lần đăng nhập đầu tiên. Vui lòng đổi mật khẩu trước khi sử dụng các chức năng khác.</div>
  <?php endif; ?>

  <?php if ($section === 'home'): ?>
    <section class="student-welcome">
      <div>
        <span class="hero-eyebrow">Cổng thông tin sinh viên</span>
        <h2>Xin chào, <?= app_e($student['ho_ten']) ?>!</h2>
        <p>Chọn một chức năng bên dưới để bắt đầu.</p>
      </div>
      <div class="student-welcome-meta">
        <strong><?= app_e($student['ma_sv']) ?></strong>
        <span><?= app_e($student['ten_lop']) ?></span>
      </div>
    </section>
    <section class="student-function-grid" aria-label="Năm chức năng chính">
      <?php foreach (array_slice($sections, 1, 5, true) as $key => $label): ?>
        <a class="student-function-card" href="<?= app_e(app_url('student/portal.php?section=' . rawurlencode($key))) ?>">
          <span class="student-function-index">0<?= array_search($key, array_keys($sections), true) ?></span>
          <strong><?= app_e($label) ?></strong>
          <span class="student-function-arrow" aria-hidden="true">→</span>
        </a>
      <?php endforeach; ?>
    </section>
  <?php elseif ($section === 'results'): ?>
    <section class="portal-panel results-panel">
      <div class="portal-panel-heading">
        <div><h2>Thông tin chi tiết kết quả học tập</h2><p><?= count($results) ?> học phần được hiển thị</p></div>
      </div>

      <div class="results-summary">
        <div class="results-summary-card"><span>Mã sinh viên</span><strong><?= app_e($student['ma_sv']) ?></strong></div>
        <div class="results-summary-card"><span>Xếp loại học tập (Hệ 4)</span><strong><?= app_e($classify4($averageScore4)) ?></strong></div>
        <div class="results-summary-card"><span>Xếp loại học tập (Hệ 10)</span><strong><?= app_e($classify10($averageScore)) ?></strong></div>
        <div class="results-summary-card"><span>TBC học tập (Hệ 4)</span><strong><?= $averageScore4 === null ? '—' : number_format($averageScore4, 2, '.', '') ?></strong></div>
        <div class="results-summary-card"><span>TBC học tập (Hệ 10)</span><strong><?= $averageScore === null ? '—' : number_format($averageScore, 2, '.', '') ?></strong></div>
        <div class="results-summary-card"><span>Số tín chỉ tích lũy</span><strong><?= $accumulatedCredits ?> / <?= $studiedCredits ?></strong></div>
        <div class="results-summary-card"><span>Số tín chỉ học tập</span><strong><?= $studiedCredits ?></strong></div>
        <div class="results-summary-card"><span>Số học phần đã học</span><strong><?= count($gradedResults) ?></strong></div>
      </div>

      <div class="results-note"><strong>Giải thích:</strong> Số tín chỉ tích lũy là tổng số tín chỉ của các học phần đạt từ điểm D trở lên.</div>

      <form method="get" class="results-filters">
        <input type="hidden" name="section" value="results">
        <label>Học kỳ
          <select name="result_hk">
            <option value="">— Tất cả học kỳ —</option>
            <?php for ($semester = 1; $semester <= 3; $semester++): ?>
              <option value="<?= $semester ?>" <?= $resultSemester === $semester ? 'selected' : '' ?>>Học kỳ <?= $semester ?></option>
            <?php endfor; ?>
          </select>
        </label>
        <label>Năm học
          <select name="result_nh">
            <option value="">— Tất cả năm học —</option>
            <?php foreach ($resultYears as $year): ?>
              <option value="<?= app_e($year) ?>" <?= $resultAcademicYear === $year ? 'selected' : '' ?>><?= app_e($year) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>Ngành học
          <select disabled><option>Chuyên ngành chính</option></select>
        </label>
        <div class="results-filter-actions"><button class="btn primary" type="submit">Xem kết quả</button><a class="btn secondary" href="<?= app_e(app_url('student/portal.php?section=results')) ?>">Xóa bộ lọc</a></div>
      </form>

      <h3 class="results-table-title">▤ Danh sách điểm học phần đã học</h3>
      <div class="table-wrap student-results-table">
        <table class="student-mobile-table student-results-table-grid">
          <thead><tr><th>STT</th><th>Ký hiệu</th><th>Tên học phần</th><th>Số tín chỉ</th><th>Điểm thành phần</th><th>Điểm thi</th><th>TBC học phần</th><th>Điểm số</th><th>Điểm chữ</th><th>Ghi chú</th></tr></thead>
          <tbody>
            <?php if (!$results): ?><tr><td class="portal-empty" colspan="10">Chưa có kết quả học tập phù hợp với bộ lọc.</td></tr><?php endif; ?>
            <?php foreach ($results as $rowNumber => $row): ?>
              <?php $letter = (string)($row['xep_loai'] ?? ''); $score4 = $row['diem_tk'] === null ? null : ($gradePointMap[$letter] ?? null); ?>
              <tr>
                <td><?= $rowNumber + 1 ?></td>
                <td><?= app_e($row['ma_hp']) ?></td>
                <td><?= app_e($row['ten_hp']) ?></td>
                <td><?= (int)$row['so_tin_chi'] ?></td>
                <td><?= $row['diem_qt'] === null ? '—' : 'QT: '.number_format((float)$row['diem_qt'], 2, '.', '') ?></td>
                <td><?= $row['diem_thi'] === null ? '—' : number_format((float)$row['diem_thi'], 2, '.', '') ?></td>
                <td class="results-score"><?= $row['diem_tk'] === null ? '—' : number_format((float)$row['diem_tk'], 2, '.', '') ?></td>
                <td><?= $score4 === null ? '—' : number_format((float)$score4, 1, '.', '') ?></td>
                <td class="results-letter"><?= app_e($letter !== '' ? $letter : '—') ?></td>
                <td><?= app_e($gradeStatusLabels[$row['trang_thai']] ?? $row['trang_thai']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>
  <?php elseif ($section === 'profile'): ?>
    <section class="portal-panel">
      <h2>Thông tin cá nhân</h2>
      <form method="post" class="grid portal-profile-form">
        <input type="hidden" name="csrf" value="<?= app_e($csrf) ?>">
        <input type="hidden" name="action" value="update_profile">
        <label>Mã sinh viên<input value="<?= app_e($student['ma_sv']) ?>" readonly></label>
        <label>Họ tên<input name="ho_ten" value="<?= app_e($student['ho_ten']) ?>" maxlength="120" required></label>
        <label>Giới tính<select name="gioi_tinh"><?php foreach (['Nam', 'Nữ', 'Khác'] as $gender): ?><option value="<?= app_e($gender) ?>" <?= $student['gioi_tinh'] === $gender ? 'selected' : '' ?>><?= app_e($gender) ?></option><?php endforeach; ?></select></label>
        <label>Ngày sinh<input type="date" name="ngay_sinh" value="<?= app_e($student['ngay_sinh'] ?? '') ?>"></label>
        <label>Điện thoại<input type="tel" name="dien_thoai" value="<?= app_e($student['dien_thoai'] ?? '') ?>" maxlength="25"></label>
        <label>Lớp<input value="<?= app_e($student['ma_lop'].' · '.$student['ten_lop']) ?>" readonly></label>
        <div class="actions"><button class="btn primary" type="submit">Lưu thông tin</button></div>
      </form>
    </section>
    <section class="portal-panel">
      <h2>Đổi mật khẩu</h2>
      <form method="post" class="grid portal-password-form">
        <input type="hidden" name="csrf" value="<?= app_e($csrf) ?>">
        <input type="hidden" name="action" value="change_password">
        <label>Mật khẩu hiện tại<input type="password" name="mat_khau_hien_tai" autocomplete="current-password" required></label>
        <label>Mật khẩu mới<input type="password" name="mat_khau_moi" minlength="8" autocomplete="new-password" required></label>
        <label>Xác nhận mật khẩu mới<input type="password" name="xac_nhan_mat_khau" minlength="8" autocomplete="new-password" required></label>
        <div class="actions"><button class="btn primary" type="submit">Đổi mật khẩu</button></div>
      </form>
    </section>
  <?php elseif ($section === 'schedule'): ?>
    <section class="portal-panel">
      <form method="get" class="portal-term-filter">
        <input type="hidden" name="section" value="schedule">
        <label>Học kỳ<select name="hk"><?php foreach ($semesterOptions as $option): ?><option value="<?= $option ?>" <?= $semester === $option ? 'selected' : '' ?>>Học kỳ <?= $option ?></option><?php endforeach; ?></select></label>
        <label>Năm học<select name="nh" required>
          <?php foreach ($resultYears as $year): ?><option value="<?= app_e($year) ?>" <?= $academicYear === $year ? 'selected' : '' ?>><?= app_e($year) ?></option><?php endforeach; ?>
        </select></label>
        <button class="btn" type="submit">Xem thời khóa biểu</button>
      </form>
      <div class="table-wrap student-mobile-table-wrap">
        <table class="student-mobile-table student-schedule-table">
          <thead><tr><th>Thứ</th><th>Tiết</th><th>Học phần</th><th>Phòng</th><th>Giảng viên</th></tr></thead>
          <tbody>
            <?php if (!$schedule): ?><tr><td class="portal-empty" colspan="5">Chưa có thời khóa biểu cho lớp trong học kỳ/năm học này.</td></tr><?php endif; ?>
            <?php foreach ($schedule as $row): ?>
              <?php $hasSchedule = $row['thu'] !== null; ?>
              <tr>
                <td><?= $hasSchedule ? app_e($weekdayLabels[(int)$row['thu']] ?? '—') : 'Chưa xếp lịch' ?></td>
                <td><?= $hasSchedule ? (int)$row['tiet_bat_dau'].'–'.((int)$row['tiet_bat_dau'] + (int)$row['so_tiet'] - 1) : '—' ?></td>
                <td><?= app_e($row['ma_hp'].' · '.$row['ten_hp']) ?></td>
                <td><?= $hasSchedule ? app_e($row['phong']) : 'Chưa xếp lịch' ?></td>
                <td><?= $hasSchedule ? app_e($row['giang_vien'] ?? '—') : '—' ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>
  <?php elseif ($section === 'subjects'): ?>
    <section class="portal-panel">
      <h2>Học phần</h2>
      <div class="table-wrap">
        <table>
          <thead><tr><th>Mã học phần</th><th>Tên học phần</th><th>Tín chỉ</th></tr></thead>
          <tbody>
            <?php if (!$subjects): ?><tr><td class="portal-empty" colspan="3">Chưa có học phần đang mở.</td></tr><?php endif; ?>
            <?php foreach ($subjects as $row): ?><tr><td><?= app_e($row['ma_hp']) ?></td><td><?= app_e($row['ten_hp']) ?></td><td><?= (int)$row['so_tin_chi'] ?></td></tr><?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>
  <?php elseif ($section === 'registration'): ?>
    <section class="portal-panel">
      <form method="get" class="portal-term-filter">
        <input type="hidden" name="section" value="registration">
        <label>Học kỳ<select name="hk"><?php foreach ($semesterOptions as $option): ?><option value="<?= $option ?>" <?= $semester === $option ? 'selected' : '' ?>>Học kỳ <?= $option ?></option><?php endforeach; ?></select></label>
        <label>Năm học<select name="nh" required>
          <?php foreach ($resultYears as $year): ?><option value="<?= app_e($year) ?>" <?= $academicYear === $year ? 'selected' : '' ?>><?= app_e($year) ?></option><?php endforeach; ?>
        </select></label>
        <button class="btn" type="submit">Xem học phần</button>
      </form>

      <h2>Đã đăng ký · Học kỳ <?= $semester ?> · <?= app_e($academicYear) ?></h2>
      <div class="table-wrap portal-registered-list student-mobile-table-wrap">
        <table class="student-mobile-table student-registration-table">
          <thead><tr><th>Mã học phần</th><th>Tên học phần</th><th>Tín chỉ</th><th>Thời gian</th><th>Thứ</th><th>Tiết</th><th>Phòng</th><th>Giảng viên</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
          <tbody>
            <?php if (!$registrations): ?><tr><td class="portal-empty" colspan="10">Chưa đăng ký học phần nào trong kỳ này.</td></tr><?php endif; ?>
            <?php foreach ($registrations as $row): ?>
              <?php $hasSchedule = $row['thu'] !== null; ?>
              <tr>
                <td><?= app_e($row['ma_hp']) ?></td>
                <td><?= app_e($row['ten_hp']) ?></td>
                <td><?= (int)$row['so_tin_chi'] ?></td>
                <td><?= $hasSchedule ? 'Theo thời khóa biểu' : 'Chưa có lịch' ?></td>
                <td><?= $hasSchedule ? app_e($weekdayLabels[(int)$row['thu']] ?? '—') : '—' ?></td>
                <td><?= $hasSchedule ? (int)$row['tiet_bat_dau'].'–'.((int)$row['tiet_bat_dau'] + (int)$row['so_tiet'] - 1) : '—' ?></td>
                <td><?= $hasSchedule ? app_e($row['phong']) : '—' ?></td>
                <td><?= $hasSchedule ? app_e($row['giang_vien'] ?? '—') : '—' ?></td>
                <td><strong><?= app_e($registrationStatusLabels[$row['trang_thai']] ?? $row['trang_thai']) ?></strong><?php if (!empty($row['ly_do_tu_choi'])): ?><br><small><?= app_e($row['ly_do_tu_choi']) ?></small><?php endif; ?></td>
                <td class="ops"><?php if ($row['trang_thai'] === 'Cho_duyet'): ?><form method="post" action="<?= app_e(app_url('student/portal.php?section=registration')) ?>" class="inline"><input type="hidden" name="csrf" value="<?= app_e($csrf) ?>"><input type="hidden" name="action" value="cancel_registration"><input type="hidden" name="registration_id" value="<?= (int)$row['id'] ?>"><button class="btn sm danger" type="submit" data-confirm="Hủy đăng ký học phần này?">Hủy đăng ký</button></form><?php else: ?><span class="muted">—</span><?php endif; ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <h2>Chọn học phần</h2>
      <p class="muted">Kiểm tra đầy đủ thời gian, thứ, tiết, phòng và giảng viên trước khi chọn học phần.</p>
      <form method="post">
        <input type="hidden" name="csrf" value="<?= app_e($csrf) ?>">
        <input type="hidden" name="action" value="register_courses">
        <input type="hidden" name="hoc_ky" value="<?= $semester ?>">
        <input type="hidden" name="nam_hoc" value="<?= app_e($academicYear) ?>">
        <div class="table-wrap portal-course-list student-mobile-table-wrap">
          <table class="student-mobile-table student-course-table">
            <thead><tr><th>Chọn</th><th>Mã học phần</th><th>Tên học phần</th><th>Số TC</th><th>Thời gian</th><th>Thứ</th><th>Tiết</th><th>Phòng</th><th>Giảng viên</th></tr></thead>
            <tbody>
              <?php foreach ($subjects as $row): ?>
                <?php $isRegistered = in_array((int)$row['id'], $registeredSubjectIds, true); $hasSchedule = $row['thu'] !== null; ?>
                <tr class="<?= $isRegistered ? 'registered' : '' ?>">
                  <td><input type="checkbox" name="hocphan_ids[]" value="<?= (int)$row['id'] ?>" <?= $isRegistered ? 'disabled' : '' ?> aria-label="Chọn <?= app_e($row['ma_hp']) ?>"></td>
                  <td><strong><?= app_e($row['ma_hp']) ?></strong></td>
                  <td><?= app_e($row['ten_hp']) ?></td>
                  <td><?= (int)$row['so_tin_chi'] ?></td>
                  <td><?= $hasSchedule ? 'Theo thời khóa biểu' : 'Chưa có lịch' ?></td>
                  <td><?= $hasSchedule ? app_e($weekdayLabels[(int)$row['thu']] ?? '—') : '—' ?></td>
                  <td><?= $hasSchedule ? (int)$row['tiet_bat_dau'].'–'.((int)$row['tiet_bat_dau'] + (int)$row['so_tiet'] - 1) : '—' ?></td>
                  <td><?= $hasSchedule ? app_e($row['phong']) : '—' ?></td>
                  <td><?= $hasSchedule ? app_e($row['giang_vien'] ?? '—') : '—' ?><?php if ($isRegistered): ?><br><small class="portal-registered-badge">Đã gửi đăng ký</small><?php endif; ?></td>
                </tr>
              <?php endforeach; ?>
              <?php if (!$subjects): ?><tr><td class="portal-empty" colspan="9">Chưa có học phần đang mở để đăng ký.</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>
        <?php if ($subjects): ?><div class="actions portal-register-action"><button class="btn primary" type="submit">Đăng ký học phần đã chọn</button></div><?php endif; ?>
      </form>
    </section>
  <?php endif; ?>
</main>
</body>
</html>
