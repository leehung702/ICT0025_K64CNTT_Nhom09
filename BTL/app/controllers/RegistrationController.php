<?php
declare(strict_types=1);

require_once __DIR__.'/../models/StudentPortalModel.php';
require_once __DIR__.'/../models/StudentModel.php';

final class RegistrationController
{
	public function __construct(private PDO $db)
	{
	}

	public function index(): void
	{
		$model = new StudentPortalModel($this->db);
		$studentModel = new StudentModel($this->db);
		$semester = $this->semester($_GET['hk'] ?? 1);
		$academicYear = $this->academicYear((string)($_GET['nh'] ?? ''));
		$statusFilter = (string)($_GET['status'] ?? '');
		$classFilter = app_doc_id($_GET['lop'] ?? null);
		$studentCode = trim((string)($_GET['ma_sv'] ?? ''));
		$returnUrl = 'registration.php?hk='.$semester.'&nh='.rawurlencode($academicYear);

		if ($_SERVER['REQUEST_METHOD'] === 'POST') {
			if (!app_csrf_ok($_POST)) {
				app_flash_set('error', 'Phiên làm việc không hợp lệ.');
				app_redirect($returnUrl);
			}

			$action = (string)($_POST['action'] ?? '');
			$registrationId = app_doc_id($_POST['registration_id'] ?? null);
			if ($registrationId === null) {
				app_flash_set('error', 'Đăng ký học phần không hợp lệ.');
				app_redirect($returnUrl);
			}

			if ($action === 'approve') {
				$ok = $model->updateRegistrationStatus($registrationId, 'Da_duyet');
				app_flash_set($ok ? 'ok' : 'error', $ok ? 'Đã duyệt đăng ký học phần.' : 'Không tìm thấy đăng ký học phần.');
				app_redirect($returnUrl);
			}

			if ($action === 'reject') {
				$reason = trim((string)($_POST['reason'] ?? ''));
				if (mb_strlen($reason) > 255) {
					app_flash_set('error', 'Lý do từ chối không được vượt quá 255 ký tự.');
					app_redirect($returnUrl);
				}
				$ok = $model->updateRegistrationStatus($registrationId, 'Tu_choi', $reason !== '' ? $reason : null);
				app_flash_set($ok ? 'ok' : 'error', $ok ? 'Đã từ chối đăng ký học phần.' : 'Không tìm thấy đăng ký học phần.');
				app_redirect($returnUrl);
			}

			if ($action === 'reset_status') {
				$ok = $model->updateRegistrationStatus($registrationId, 'Cho_duyet');
				app_flash_set($ok ? 'ok' : 'error', $ok ? 'Đã chuyển đăng ký về trạng thái chờ duyệt.' : 'Không tìm thấy đăng ký học phần.');
				app_redirect($returnUrl);
			}

			if ($action === 'save_schedule') {
				app_flash_set('error', 'Lich hoc duoc cau hinh san theo lop hoc phan.');
				app_redirect($returnUrl);
			}
			app_flash_set('error', 'Thao tác không hợp lệ.');
			app_redirect($returnUrl);
		}

		$requestedPage = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
		$pagination = $model->adminRegistrations(
			$semester,
			$academicYear,
			$statusFilter,
			$classFilter,
			$studentCode,
			$requestedPage === false ? 1 : (int)$requestedPage
		);
		$rows = $pagination['rows'];
		$paginationUrl = 'admin/registrations.php';
		$classes = $studentModel->classes();
		$studentCodes = $studentModel->codes();
		$csrf = app_csrf_token();
		$flash = app_flash_get();
		require __DIR__.'/../views/registration/index.php';
	}

	private function semester(mixed $value): int
	{
		$semester = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 3]]);
		return $semester === false ? 1 : (int)$semester;
	}

	private function academicYear(string $value): string
	{
		$value = trim($value);
		if (preg_match('/^(\d{4})-(\d{4})$/', $value, $matches) && (int)$matches[2] === (int)$matches[1] + 1) {
			return $value;
		}
		$year = (int)date('Y');
		if ((int)date('n') < 9) {
			$year--;
		}
		return $year.'-'.($year + 1);
	}
}
