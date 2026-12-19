<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
	header('Allow: POST');
	http_response_code(405);
	exit('Phương thức yêu cầu không được hỗ trợ.');
}
if (!app_csrf_ok($_POST)) {
	http_response_code(403);
	exit('Yêu cầu không hợp lệ.');
}

app_destroy_session();
app_redirect('auth/login.php');