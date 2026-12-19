<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
require_once dirname(__DIR__, 2) . '/app/controllers/GradeController.php';
app_require_login_relative('auth/login.php');
(new GradeController($pdo))->index();
