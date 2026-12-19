<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
require_once dirname(__DIR__, 2) . '/app/controllers/StudentPortalController.php';
app_require_student();
(new StudentPortalController($pdo))->index();