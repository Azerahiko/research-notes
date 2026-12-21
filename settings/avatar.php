<?php

/**
 * Menyajikan foto profil milik user yang sedang login.
 * @var mysqli $conn
 */

require_once __DIR__ . '/../includes/auth.php';

$user_id = (int) $_SESSION['user_id'];
session_write_close(); // lepas kunci session, gambar tidak perlu menulis session

$stmt = mysqli_prepare($conn, 'SELECT foto_profil FROM users WHERE id = ? LIMIT 1');
mysqli_stmt_bind_param($stmt, 'i', $user_id);
mysqli_stmt_execute($stmt);
$row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);
$file = $row['foto_profil'] ?? null;

$mime_by_ext = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
$matches     = [];
$valid       = is_string($file) && preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $file, $matches) === 1;
$path        = $valid ? AVATAR_DIR . $file : '';

if (!$valid || !is_file($path)) {
    http_response_code(404);
    exit;
}

header('Content-Type: ' . $mime_by_ext[$matches[1]]);
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=86400');
readfile($path);