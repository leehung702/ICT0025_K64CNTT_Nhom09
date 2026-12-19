<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
require_once dirname(__DIR__, 2) . '/app/controllers/ClassController.php';
app_require_login_relative('auth/login.php');
(new ClassController($pdo))->index();
