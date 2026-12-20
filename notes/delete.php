<?php

/**
 * @var mysqli $conn
 */

require_once __DIR__ . '/../includes/auth.php';

$user_id = (int) $_SESSION['user_id'];
$id      = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['csrf_token'] ?? '') && $id && $id > 0) {
    $stmt = mysqli_prepare($conn, 'DELETE FROM notes WHERE id = ? AND user_id = ?');
    mysqli_stmt_bind_param($stmt, 'ii', $id, $user_id);
    mysqli_stmt_execute($stmt);
    $deleted = mysqli_stmt_affected_rows($stmt) > 0;
    mysqli_stmt_close($stmt);

    if ($deleted) {
        $_SESSION['flash_success'] = 'Catatan berhasil dihapus.';
    }
}

header('Location: ' . BASE_URL . '/notes/index.php');
exit;