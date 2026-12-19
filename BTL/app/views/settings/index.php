<?php
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Cài đặt</title>
  <link rel="stylesheet" href="<?= app_e(app_url('assets/css/style.css?v=20261208-static-page-header')) ?>">
  <script src="<?= app_e(app_url('assets/js/action-ui.js?v=20261208-static-page-header')) ?>" defer></script>
  
</head>
<body>
<?php include_once __DIR__ . '/../partials/sidebar.php'; ?>
<main class="wrap">
  <?php if ($flash): ?>
    <div class="alert <?= $flash['loai'] === 'ok' ? 'ok' : 'err' ?>"><?= app_e($flash['noi_dung']) ?></div>
  <?php endif; ?>
  <?php if ($errors): ?>
    <div class="alert err" role="alert"><ul><?php foreach ($errors as $error): ?><li><?= app_e($error) ?></li><?php endforeach; ?></ul></div>
  <?php endif; ?>

  <section class="card">
    <h2>Thông tin cá nhân</h2>
    <p class="muted">Tên đăng nhập mới sẽ được dùng cho lần đăng nhập tiếp theo.</p>
    <form method="post" class="grid">
      <input type="hidden" name="csrf" value="<?= app_e($csrf) ?>">
      <input type="hidden" name="action" value="update_profile">
      <label>Họ và tên
        <input type="text" name="ho_ten" value="<?= app_e($profileInput['ho_ten']) ?>" maxlength="120" placeholder="Ví dụ: Nguyễn Văn An" autocomplete="name" required>
      </label>
      <label>Tên đăng nhập
        <input type="text" name="ten_dang_nhap" value="<?= app_e($profileInput['ten_dang_nhap']) ?>" minlength="3" maxlength="50" pattern="[A-Za-z0-9._-]{3,50}" placeholder="Ví dụ: nguyenvana" autocomplete="username" required>
      </label>
      <label>Số điện thoại
        <input type="tel" name="so_dien_thoai" value="<?= app_e($profileInput['so_dien_thoai']) ?>" maxlength="25" placeholder="Ví dụ: 0912345678" autocomplete="tel">
      </label>
      <label>Email
        <input type="email" name="email" value="<?= app_e($profileInput['email']) ?>" maxlength="255" placeholder="Ví dụ: ten@example.com" autocomplete="email">
      </label>
      <div class="actions">
        <button type="submit" class="btn primary">Lưu thông tin</button>
      </div>
    </form>
  </section>

  <section class="card">
    <h2>Đổi mật khẩu</h2>
    <p class="muted">Mật khẩu mới cần có ít nhất 8 ký tự.</p>
    <form method="post" class="grid">
      <input type="hidden" name="csrf" value="<?= app_e($csrf) ?>">
      <input type="hidden" name="action" value="change_password">
      <label>Mật khẩu hiện tại<input type="password" name="current_password" placeholder="Nhập mật khẩu hiện tại" autocomplete="current-password" required></label>
      <label>Mật khẩu mới<input type="password" name="new_password" placeholder="Ít nhất 8 ký tự" autocomplete="new-password" minlength="8" required></label>
      <label>Xác nhận mật khẩu mới<input type="password" name="confirm_password" placeholder="Nhập lại mật khẩu mới" autocomplete="new-password" minlength="8" required></label>
      <div class="actions">
        <button type="submit" class="btn primary">Lưu mật khẩu mới</button>
        <a class="btn" href="<?= app_e(app_url('admin/grades.php')) ?>">Hủy</a>
      </div>
    </form>
  </section>
</main>
</body>
</html>
