<?php
declare(strict_types=1);

require_once __DIR__.'/../models/StudentModel.php';
require_once __DIR__.'/../models/StudentPortalModel.php';

final class StudentPortalController
{
	private const SECTIONS = [
		'home' => 'Trang sinh viên',
		'results' => 'Kết quả học tập',
		'schedule' => 'Thời khóa biểu',
		'registration' => 'Đăng ký học phần',
		'profile' => 'Thông tin cá nhân',
	];

	private StudentModel $students;
	private StudentPortalModel $portal;

	public function __construct(private PDO $db)
	{
		$this->students = new StudentModel($db);
		$this->portal = new StudentPortalModel($db);
		$this->portal->ensureSchema();
	}

	public function index(): void
	{
		$studentId = (int)$_SESSION['student_id'];
		$student = $this->portal->profile($studentId);
		if ($student === null) {
			$_SESSION = [];
			session_destroy();
			app_redirect('login.php');
		}

		$section = (string)($_GET['section'] ?? 'home');
		if (!isset(self::SECTIONS[$section])) {
			$section = 'home';
		}

		$semester = $this->semester($_GET['hk'] ?? 1);
		$academicYear = $this->academicYear((string)($_GET['nh'] ?? ''));
		$returnUrl = $this->sectionUrl($section, $semester, $academicYear);

		if ($_SERVER['REQUEST_METHOD'] === 'POST') {
			if (!app_csrf_ok($_POST)) {
				app_flash_set('error', 'Phiên làm việc không hợp lệ, vui lòng thử lại.');
				app_redirect($returnUrl);
			}

			$action = (string)($_POST['action'] ?? '');
			if ($action === 'update_profile') {
				$this->updateProfile($studentId, $returnUrl);
			}
			if ($action === 'change_password') {
				$this->changePassword($studentId, $returnUrl);
			}
			if ($action === 'register_courses') {
				$this->registerCourses($studentId);
			}
			if ($action === 'cancel_registration') {
				$this->cancelRegistration($studentId, $returnUrl);
			}

			app_flash_set('error', 'Thao tác không hợp lệ.');
			app_redirect($returnUrl);
		}
		if (!empty($_SESSION['must_change_password']) && $section !== 'profile') {
			app_redirect('student-portal.php?section=profile&force_password=1');
		}

		$semesterOptions = [1, 2, 3];
		$resultSemester = $this->optionalSemester($_GET['result_hk'] ?? null);
		$resultAcademicYear = $this->optionalAcademicYear((string)($_GET['result_nh'] ?? ''));
		$results = $this->portal->results($studentId, $resultSemester, $resultAcademicYear);
		$subjects = $this->portal->subjects((int)$student['lop_id'], $semester, $academicYear);
		$registrations = $this->portal->registrations($studentId, $semester, $academicYear);
		$schedule = $this->portal->schedule($studentId, (int)$student['lop_id'], $semester, $academicYear);
		$registeredSubjectIds = array_map('intval', array_column($registrations, 'hocphan_id'));
		$sections = self::SECTIONS;
		$csrf = app_csrf_token();
		$flash = app_flash_get();
		require __DIR__.'/../views/student/portal.php';
	}

	private function updateProfile(int $studentId, string $returnUrl): never
	{
		$fullName = trim((string)($_POST['ho_ten'] ?? ''));
		$gender = (string)($_POST['gioi_tinh'] ?? '');
		$birthDate = trim((string)($_POST['ngay_sinh'] ?? ''));
		$phone = trim((string)($_POST['dien_thoai'] ?? ''));
		if ($fullName === '' || mb_strlen($fullName) > 120) {
			app_flash_set('error', 'Họ tên là bắt buộc và không được vượt quá 120 ký tự.');
			app_redirect($returnUrl);
		}
		if (!in_array($gender, ['Nam', 'Nữ', 'Khác'], true)) {
			app_flash_set('error', 'Giới tính không hợp lệ.');
			app_redirect($returnUrl);
		}
		if ($birthDate !== '') {
			$date = DateTimeImmutable::createFromFormat('!Y-m-d', $birthDate);
			if ($date === false || $date->format('Y-m-d') !== $birthDate) {
				app_flash_set('error', 'Ngày sinh không hợp lệ.');
				app_redirect($returnUrl);
			}
		}

		if ($phone !== '' && (!preg_match('/^[+0-9(). -]{7,25}$/', $phone) || preg_match_all('/[0-9]/', $phone) < 7)) {
			app_flash_set('error', 'Sá»‘ Ä‘iá»‡n thoáº¡i khÃ´ng há»£p lá»‡.');
			app_redirect($returnUrl);
		}

		$this->portal->updateProfile($studentId, [
			'ho_ten' => $fullName,
			'gioi_tinh' => $gender,
			'ngay_sinh' => $birthDate !== '' ? $birthDate : null,
			'dien_thoai' => $phone !== '' ? $phone : null,
		]);
		$_SESSION['ten_dang_nhap'] = $fullName;
		app_flash_set('ok', 'Đã cập nhật thông tin cá nhân.');
		app_redirect($returnUrl);
	}

	private function changePassword(int $studentId, string $returnUrl): never
	{
		$currentPassword = (string)($_POST['mat_khau_hien_tai'] ?? '');
		$newPassword = (string)($_POST['mat_khau_moi'] ?? '');
		$confirmation = (string)($_POST['xac_nhan_mat_khau'] ?? '');
		if (mb_strlen($newPassword) < 8) {
			app_flash_set('error', 'Mật khẩu mới phải có ít nhất 8 ký tự.');
			app_redirect($returnUrl);
		}
		if ($newPassword !== $confirmation) {
			app_flash_set('error', 'Xác nhận mật khẩu mới không khớp.');
			app_redirect($returnUrl);
		}
		if (!$this->students->changePassword($studentId, $currentPassword, $newPassword)) {
			app_flash_set('error', 'Mật khẩu hiện tại không đúng.');
			app_redirect($returnUrl);
		}

		$_SESSION['must_change_password'] = false;
		app_flash_set('ok', 'Đã đổi mật khẩu.');
		app_redirect($returnUrl);
	}

	private function registerCourses(int $studentId): never
	{
		$semester = filter_var($_POST['hoc_ky'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 3]]);
		$academicYear = $this->academicYear((string)($_POST['nam_hoc'] ?? ''));
		$returnUrl = $this->sectionUrl('registration', $semester === false ? 1 : (int)$semester, $academicYear);
		$requestedIds = $_POST['hocphan_ids'] ?? [];
		if ($semester === false || !is_array($requestedIds)) {
			app_flash_set('error', 'Học kỳ hoặc danh sách học phần không hợp lệ.');
			app_redirect($returnUrl);
		}

		$subjectIds = array_values(array_unique(array_filter(array_map('app_doc_id', $requestedIds))));
		if (!$subjectIds) {
			app_flash_set('error', 'Hãy chọn ít nhất một học phần để đăng ký.');
			app_redirect($returnUrl);
		}

		$registered = 0;
		$alreadyRegistered = 0;
		try {
			$this->db->beginTransaction();
			foreach ($subjectIds as $subjectId) {
				if ($this->portal->register($studentId, $subjectId, (int)$semester, $academicYear)) {
					$registered++;
				} else {
					$alreadyRegistered++;
				}
			}
			$this->db->commit();
		} catch (PDOException $exception) {
			if ($this->db->inTransaction()) {
				$this->db->rollBack();
			}
			if (($exception->errorInfo[0] ?? '') !== '23000') {
				throw $exception;
			}
			app_flash_set('error', 'Một hoặc nhiều học phần đã được đăng ký trước đó.');
			app_redirect($returnUrl);
		}

		if ($registered > 0) {
			$message = 'Đã đăng ký '.$registered.' học phần.';
			if ($alreadyRegistered > 0) {
				$message .= ' Bỏ qua '.$alreadyRegistered.' học phần đã đăng ký.';
			}
			app_flash_set('ok', $message);
		} else {
			app_flash_set('error', 'Các học phần đã chọn đã được đăng ký hoặc không còn mở.');
		}
		app_redirect($returnUrl);
	}

	private function cancelRegistration(int $studentId, string $returnUrl): never
	{
		$registrationId = app_doc_id($_POST['registration_id'] ?? null);
		if ($registrationId === null) {
			app_flash_set('error', 'Đăng ký học phần không hợp lệ.');
			app_redirect($returnUrl);
		}

		$cancelled = $this->portal->cancelRegistration($studentId, $registrationId);
		app_flash_set(
			$cancelled ? 'ok' : 'error',
			$cancelled
				? 'Đã hủy đăng ký học phần.'
				: 'Không thể hủy: đăng ký không tồn tại hoặc đã được quản trị viên duyệt.'
		);
		app_redirect($returnUrl);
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

	private function semester(mixed $value): int
	{
		$semester = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 3]]);
		return $semester === false ? 1 : (int)$semester;
	}

	private function optionalSemester(mixed $value): ?int
	{
		if ($value === null || $value === '') {
			return null;
		}
		$semester = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 3]]);
		return $semester === false ? null : (int)$semester;
	}

	private function optionalAcademicYear(string $value): ?string
	{
		$value = trim($value);
		if ($value === '') {
			return null;
		}
		if (preg_match('/^(\d{4})-(\d{4})$/', $value, $matches)
			&& (int)$matches[2] === (int)$matches[1] + 1) {
			return $value;
		}
		return null;
	}

	private function sectionUrl(string $section, int $semester, string $academicYear): string
	{
		return 'student-portal.php?section='.rawurlencode($section).'&hk='.$semester.'&nh='.rawurlencode($academicYear);
	}
}
