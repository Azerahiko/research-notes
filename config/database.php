<?php
// Config

define('BASE_URL', '/research-notes');
define('TARGET_APP', 'LifeFit');
define('TARGET_URL', 'https://lifefit.page.gd/');
define('UPLOAD_DIR', __DIR__ . '/../assets/uploads/');

$db_host = 'localhost';
$db_user = 'root';
$db_pass = '0501';
$db_name = 'db_research_notes';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = mysqli_connect($db_host, $db_user, $db_pass, $db_name);
    mysqli_set_charset($conn, 'utf8mb4');
} catch (mysqli_sql_exception $e) {
    error_log('Koneksi DB gagal: ' . $e->getMessage());
    http_response_code(500);
    exit('Terjadi gangguan koneksi ke database');
}

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}

// Escape output HTML.
function esc(?string $text): string
{
    return htmlspecialchars($text ?? '', ENT_QUOTES, 'UTF-8');
}

// Token CSRF per session.
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Bandingkan token pakai hash_equals
function verify_csrf(?string $token): bool
{
    return isset($_SESSION['csrf_token'])
        && is_string($token)
        && hash_equals($_SESSION['csrf_token'], $token);
}

// Helper: validasi & simpan screenshot secara aman (maks. 2 MB)
function upload_screenshot(array $file): array
{
    $error_code = $file['error'] ?? UPLOAD_ERR_NO_FILE;

    if ($error_code === UPLOAD_ERR_NO_FILE) {
        return ['filename' => null, 'error' => null];
    }

    if ($error_code === UPLOAD_ERR_INI_SIZE || $error_code === UPLOAD_ERR_FORM_SIZE) {
        return ['filename' => null, 'error' => 'Ukuran gambar melebihi batas maksimal server.'];
    }

    if ($error_code !== UPLOAD_ERR_OK) {
        return ['filename' => null, 'error' => 'Gagal mengunggah gambar, silakan coba lagi.'];
    }

    $tmp_path = $file['tmp_name'] ?? '';
    if ($tmp_path === '' || !is_uploaded_file($tmp_path)) {
        return ['filename' => null, 'error' => 'File unggahan tidak valid.'];
    }

    $max_size = 2 * 1024 * 1024; // 2 MB
    if (($file['size'] ?? 0) <= 0 || $file['size'] > $max_size) {
        return ['filename' => null, 'error' => 'Ukuran gambar wajib di bawah 2 MB.'];
    }

    // 1. Cek ekstensi asli dari nama file
    $ext = strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));
    $allowed_ext = [
        'image/jpeg' => ['jpg', 'jpeg'],
        'image/png'  => ['png'],
        'image/webp' => ['webp'],
    ];
    $save_ext = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    // 2. Cek MIME asli dari isi file (jangan percaya $_FILES['type'] dari browser)
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime  = $finfo ? finfo_file($finfo, $tmp_path) : '';

    if (!isset($allowed_ext[$mime]) || !in_array($ext, $allowed_ext[$mime], true)) {
        return ['filename' => null, 'error' => 'Format gambar harus JPG, PNG, atau WEBP asli.'];
    }

    // 3. Pastikan file benar-benar gambar dengan dimensi valid
    $image_info = @getimagesize($tmp_path);
    if ($image_info === false || ($image_info[0] ?? 0) <= 0 || ($image_info[1] ?? 0) <= 0) {
        return ['filename' => null, 'error' => 'File yang diunggah bukan gambar yang valid.'];
    }

    // Pastikan folder upload tersedia dan bisa ditulis
    if (!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR, 0755, true)) {
        return ['filename' => null, 'error' => 'Folder upload tidak dapat dibuat.'];
    }
    if (!is_writable(UPLOAD_DIR)) {
        return ['filename' => null, 'error' => 'Folder upload tidak memiliki izin tulis.'];
    }

    // 4. Buat nama acak tanpa menyisakan nama file asli dari user
    $new_filename = bin2hex(random_bytes(16)) . '.' . $save_ext[$mime];
    $destination  = UPLOAD_DIR . $new_filename;

    if (!move_uploaded_file($tmp_path, $destination)) {
        return ['filename' => null, 'error' => 'Gagal menyimpan file gambar.'];
    }

    @chmod($destination, 0644);
    return ['filename' => $new_filename, 'error' => null];
}

// Helper: hapus file screenshot lama secara aman
function delete_screenshot(?string $filename): void
{
    if (empty($filename)) {
        return;
    }

    $safe_name = basename($filename);
    $full_path = UPLOAD_DIR . $safe_name;

    if (is_file($full_path)) {
        @unlink($full_path);
    }
}