<?php
$currentPage = basename((string)($_SERVER['SCRIPT_NAME'] ?? 'index.php'));
$navigation = [
    'grades.php' => ['label' => 'Quản lý điểm', 'href' => 'admin/grades.php', 'icon' => '<path d="M3 3v18h18"/><path d="m19 9-5 5-4-4-3 3"/>'],
    'students.php' => ['label' => 'Sinh viên', 'href' => 'admin/students.php', 'icon' => '<path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="10" cy="7" r="4"/><path d="M20 8v6m3-3h-6"/>'],
    'classes.php' => ['label' => 'Lớp học', 'href' => 'admin/classes.php', 'icon' => '<path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/><path d="M9 9v.01M9 12v.01M9 15v.01M9 18v.01"/>'],
    'subjects.php' => ['label' => 'Học phần', 'href' => 'admin/subjects.php', 'icon' => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/>'],
    'registrations.php' => ['label' => 'Duyệt đăng ký', 'href' => 'admin/registrations.php', 'icon' => '<path d="M4 4h16v16H4z"/><path d="M8 2v4M16 2v4M8 12h8M12 8v8"/>'],
    'trash.php' => ['label' => 'Thùng rác', 'href' => 'admin/trash.php', 'icon' => '<path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="m19 6-1 14H6L5 6"/><path d="M10 11v5m4-5v5"/>'],
];
$settingsIcon = '<circle cx="12" cy="12" r="3"/><path d="m19.4 15 .1.1 1.4 1.1-1.4 2.4-1.7-.7a8 8 0 0 1-1.5.9l-.3 1.8h-2.8l-.3-1.8a8 8 0 0 1-1.5-.9l-1.7.7-1.4-2.4 1.4-1.1a7 7 0 0 1 0-1.8l-1.4-1.1 1.4-2.4 1.7.7a8 8 0 0 1 1.5-.9l.3-1.8h2.8l.3 1.8a8 8 0 0 1 1.5.9l1.7-.7 1.4 2.4-1.4 1.1a7 7 0 0 1 0 1.8Z"/>';
$logoutIcon = '<path d="M10 17l5-5-5-5"/><path d="M15 12H3"/><path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/>';
?>
<?php include_once __DIR__.'/school-header.php'; ?>
<aside class="app-sidebar">
  <button class="sidebar-toggle" type="button" aria-label="Thu gọn thanh điều hướng" title="Thu gọn thanh điều hướng" aria-expanded="true">
    <svg class="sidebar-toggle-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m15 18-6-6 6-6"/></svg>
  </button>
  <a class="sidebar-brand" href="<?= app_e(app_url('admin/grades.php')) ?>">
    <img src="<?= app_e(app_url('assets/images/image-20200422095507-1.png?v=20261208-logo')) ?>" alt="">
    <span>Quản lý<br>đào tạo</span>
  </a>
  <span class="sidebar-caption">CHỨC NĂNG</span>
  <nav class="sidebar-nav" aria-label="Điều hướng chính">
    <?php foreach ($navigation as $page => $item): ?>
      <a class="sidebar-link <?= $currentPage === $page ? 'active' : '' ?>" href="<?= app_e(app_url($item['href'])) ?>" title="<?= app_e($item['label']) ?>" <?= $currentPage === $page ? 'aria-current="page"' : '' ?>>
        <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><?= $item['icon'] ?></svg>
        <span><?= app_e($item['label']) ?></span>
      </a>
    <?php endforeach; ?>
  </nav>
  <div class="sidebar-account">
    <?php if (!empty($_SESSION['username']) || !empty($_SESSION['ten_dang_nhap'])): ?>
      <span class="sidebar-user"><?= app_e($_SESSION['ten_dang_nhap'] ?? $_SESSION['username']) ?></span>
    <?php endif; ?>
    <a class="sidebar-link <?= $currentPage === 'settings.php' ? 'active' : '' ?>" href="<?= app_e(app_url('admin/settings.php')) ?>" title="Cài đặt" <?= $currentPage === 'settings.php' ? 'aria-current="page"' : '' ?>>
      <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><?= $settingsIcon ?></svg>
      <span>Cài đặt</span>
    </a>
    <form method="post" action="<?= app_e(app_url('auth/logout.php')) ?>" class="sidebar-logout-form">
      <input type="hidden" name="csrf" value="<?= app_e(app_csrf_token()) ?>">
      <button class="sidebar-link sidebar-logout" type="submit" title="Đăng xuất">
      <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><?= $logoutIcon ?></svg>
      <span>Đăng xuất</span>
      </button>
    </form>
  </div>
</aside>
