<?php
require_once __DIR__ . '/config/database.php';

$target = empty($_SESSION['user_id']) ? '/login.php' : '/dashboard/index.php';
header('Location: ' . BASE_URL . $target);
exit;