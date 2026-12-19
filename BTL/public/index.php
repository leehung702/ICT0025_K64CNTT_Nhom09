<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

$destination = 'auth/login.php';
if (!empty($_SESSION['dang_nhap']) && $_SESSION['dang_nhap'] === true) {
    $destination = ($_SESSION['vai_tro'] ?? '') === 'student'
        ? 'student/portal.php'
        : 'admin/grades.php';
}

header('Location: ' . app_url($destination));
exit;
