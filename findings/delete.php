<?php

/** 
 * @var mysqli $conn
 */

require_once __DIR__ . '/../includes/auth.php';

$user_id = (int) $_SESSION['user_id'];
$id      = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['csrf_token'] ?? '') && $id && $id > 0) {
    // 1. Ambil nama file bukti milik user terlebih dulu
    $stmt_get = mysqli_prepare($conn, 'SELECT bukti_gambar FROM findings WHERE id = ? AND user_id = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt_get, 'ii', $id, $user_id);
    mysqli_stmt_execute($stmt_get);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_get));
    mysqli_stmt_close($stmt_get);

    if ($row) {
        // 2. Hapus record database
        $stmt_del = mysqli_prepare($conn, 'DELETE FROM findings WHERE id = ? AND user_id = ?');
        mysqli_stmt_bind_param($stmt_del, 'ii', $id, $user_id);
        mysqli_stmt_execute($stmt_del);
        $deleted = mysqli_stmt_affected_rows($stmt_del) > 0;
        mysqli_stmt_close($stmt_del);

        // 3. Jika berhasil terhapus, hapus file screenshot fisiknya
        if ($deleted) {
            delete_screenshot($row['bukti_gambar']);
            $_SESSION['flash_success'] = 'Temuan bug beserta screenshot berhasil dihapus.';
        }
    }
}

header('Location: ' . BASE_URL . '/findings/index.php');
exit;