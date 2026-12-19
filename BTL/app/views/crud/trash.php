<?php $csrf = app_csrf_token(); $flash = app_flash_get(); ?>
<!DOCTYPE html>
<html lang="vi">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Thùng rác</title>
	<link rel="stylesheet" href="<?= app_e(app_url('assets/css/style.css?v=20261208-trash-polish-4')) ?>">
	<script src="<?= app_e(app_url('assets/js/action-ui.js?v=20261208-trash-ajax-2')) ?>" defer></script>
</head>
<body>
<?php include_once __DIR__.'/../partials/sidebar.php'; ?>
<main class="wrap trash-page">
	<?php if ($flash): ?>
		<div class="alert <?= $flash['loai'] === 'ok' ? 'ok' : 'err' ?>"><?= app_e($flash['noi_dung']) ?></div>
	<?php endif; ?>

	<section class="card trash-section" data-empty-message="Không có bản ghi điểm đã xóa.">
		<h2>Điểm đã xóa <span class="trash-count"><?= count($grades) ?></span></h2>
		<div class="table-wrap">
			<table>
				<thead><tr><th>Sinh viên</th><th>Học phần</th><th>HK/Năm</th><th>Tổng kết</th><th>Thao tác</th></tr></thead>
				<tbody>
					<?php if (!$grades): ?>
						<tr><td class="trash-empty" colspan="5">Không có bản ghi điểm đã xóa.</td></tr>
					<?php endif; ?>
					<?php foreach ($grades as $row): ?>
						<tr>
							<td data-label="Sinh viên"><?= app_e($row['ma_sv'].' – '.$row['ho_ten']) ?></td>
							<td data-label="Học phần"><?= app_e($row['ma_hp'].' – '.$row['ten_hp']) ?></td>
							<td data-label="HK/Năm"><?= app_e($row['hoc_ky'].' / '.$row['nam_hoc']) ?></td>
							<td data-label="Tổng kết"><?= $row['diem_tk'] === null ? '—' : number_format((float)$row['diem_tk'], 2, '.', '') ?></td>
							<td data-label="Thao tác"><div class="trash-actions">
								<form method="post" class="inline">
									<input type="hidden" name="csrf" value="<?= $csrf ?>">
									<input type="hidden" name="action" value="restore_grade">
									<input type="hidden" name="id" value="<?= $row['id'] ?>">
									<button class="btn sm" data-confirm="Khôi phục bản ghi điểm?">Khôi phục</button>
								</form>
								<form method="post" class="inline">
									<input type="hidden" name="csrf" value="<?= $csrf ?>">
									<input type="hidden" name="action" value="purge_grade">
									<input type="hidden" name="id" value="<?= $row['id'] ?>">
									<button class="btn sm danger" data-confirm="Xóa vĩnh viễn bản ghi điểm này? Thao tác không thể hoàn tác.">Xóa vĩnh viễn</button>
								</form>
							</div></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</section>

	<section class="card trash-section" data-empty-message="Không có sinh viên đã xóa.">
		<h2>Sinh viên đã xóa <span class="trash-count"><?= count($students) ?></span></h2>
		<div class="table-wrap">
			<table>
				<thead><tr><th>Mã SV</th><th>Họ tên</th><th>Lớp</th><th>Thao tác</th></tr></thead>
				<tbody>
					<?php if (!$students): ?>
						<tr><td class="trash-empty" colspan="4">Không có sinh viên đã xóa.</td></tr>
					<?php endif; ?>
					<?php foreach ($students as $row): ?>
						<tr>
							<td data-label="Mã SV"><?= app_e($row['ma_sv']) ?></td>
							<td data-label="Họ tên"><?= app_e($row['ho_ten']) ?></td>
							<td data-label="Lớp"><?= app_e($row['ma_lop']) ?></td>
							<td data-label="Thao tác"><div class="trash-actions">
								<form method="post" class="inline">
									<input type="hidden" name="csrf" value="<?= $csrf ?>">
									<input type="hidden" name="action" value="restore_student">
									<input type="hidden" name="id" value="<?= $row['id'] ?>">
									<button class="btn sm" data-confirm="Khôi phục sinh viên?">Khôi phục</button>
								</form>
								<form method="post" class="inline">
									<input type="hidden" name="csrf" value="<?= $csrf ?>">
									<input type="hidden" name="action" value="purge_student">
									<input type="hidden" name="id" value="<?= $row['id'] ?>">
									<button class="btn sm danger" data-confirm="Xóa vĩnh viễn sinh viên này? Thao tác không thể hoàn tác.">Xóa vĩnh viễn</button>
								</form>
							</div></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</section>

	<section class="card trash-section" data-empty-message="Không có học phần đã xóa.">
		<h2>Học phần đã xóa <span class="trash-count"><?= count($subjects) ?></span></h2>
		<div class="table-wrap">
			<table>
				<thead><tr><th>Mã HP</th><th>Tên học phần</th><th>Thao tác</th></tr></thead>
				<tbody>
					<?php if (!$subjects): ?>
						<tr><td class="trash-empty" colspan="3">Không có học phần đã xóa.</td></tr>
					<?php endif; ?>
					<?php foreach ($subjects as $row): ?>
						<tr>
							<td data-label="Mã HP"><?= app_e($row['ma_hp']) ?></td>
							<td data-label="Tên học phần"><?= app_e($row['ten_hp']) ?></td>
							<td data-label="Thao tác"><div class="trash-actions">
								<form method="post" class="inline">
									<input type="hidden" name="csrf" value="<?= $csrf ?>">
									<input type="hidden" name="action" value="restore_subject">
									<input type="hidden" name="id" value="<?= $row['id'] ?>">
									<button class="btn sm" data-confirm="Khôi phục học phần?">Khôi phục</button>
								</form>
								<form method="post" class="inline">
									<input type="hidden" name="csrf" value="<?= $csrf ?>">
									<input type="hidden" name="action" value="purge_subject">
									<input type="hidden" name="id" value="<?= $row['id'] ?>">
									<button class="btn sm danger" data-confirm="Xóa vĩnh viễn học phần này? Thao tác không thể hoàn tác.">Xóa vĩnh viễn</button>
								</form>
							</div></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</section>

	<section class="card trash-section" data-empty-message="Không có lớp học đã xóa.">
		<h2>Lớp học đã xóa <span class="trash-count"><?= count($classes) ?></span></h2>
		<div class="table-wrap">
			<table>
				<thead><tr><th>Mã lớp</th><th>Tên lớp</th><th>Khóa học</th><th>Thao tác</th></tr></thead>
				<tbody>
					<?php if (!$classes): ?>
						<tr><td class="trash-empty" colspan="4">Không có lớp học đã xóa.</td></tr>
					<?php endif; ?>
					<?php foreach ($classes as $row): ?>
						<tr>
							<td data-label="Mã lớp"><?= app_e($row['ma_lop']) ?></td>
							<td data-label="Tên lớp"><?= app_e($row['ten_lop']) ?></td>
							<td data-label="Khóa học"><?= app_e($row['khoa_hoc']) ?></td>
							<td data-label="Thao tác"><div class="trash-actions">
								<form method="post" class="inline">
									<input type="hidden" name="csrf" value="<?= $csrf ?>">
									<input type="hidden" name="action" value="restore_class">
									<input type="hidden" name="id" value="<?= $row['id'] ?>">
									<button class="btn sm" data-confirm="Khôi phục lớp học?">Khôi phục</button>
								</form>
								<form method="post" class="inline">
									<input type="hidden" name="csrf" value="<?= $csrf ?>">
									<input type="hidden" name="action" value="purge_class">
									<input type="hidden" name="id" value="<?= $row['id'] ?>">
									<button class="btn sm danger" data-confirm="Xóa vĩnh viễn lớp học này? Thao tác không thể hoàn tác.">Xóa vĩnh viễn</button>
								</form>
							</div></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</section>
</main>
</body>
</html>
