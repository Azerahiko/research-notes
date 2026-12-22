<?php
// Config

define('BASE_URL', '/research-notes');
define('TARGET_APP', 'LifeFit');
define('TARGET_URL', 'https://lifefit.page.gd/');

// Folder upload (harus diakhiri '/'). Lebih aman di luar document root,
// mis. '/var/www/research-notes-uploads/'. Gambar tetap tampil lewat findings/image.php.
define('UPLOAD_DIR', __DIR__ . '/../assets/uploads/');
define('AVATAR_DIR', UPLOAD_DIR . 'avatars/'); // foto profil, disajikan lewat settings/avatar.php

// Isi true hanya jika aplikasi berjalan di belakang reverse proxy tepercaya
// yang mengirim header X-Forwarded-Proto.
define('TRUST_PROXY', false);

// Batas panjang input (jumlah karakter, bukan byte)
define('INPUT_LIMIT', [
    'judul'          => 255,
    'nama_fitur'     => 100,
    'lokasi_halaman' => 150,
    'isi_catatan'    => 10000,
    'masalah'        => 5000,
    'dampak'         => 5000,
    'solusi'         => 5000,
    'keyword'        => 100,
    'username'       => 50,
    'nama'           => 100,
    'password'       => 255,
]);

// Batas upload gambar
define('UPLOAD_MAX_BYTES', 2 * 1024 * 1024); // 2 MB
define('UPLOAD_MAX_SIDE', 4096);              // piksel per sisi
define('UPLOAD_MAX_PIXELS', 12000000);        // total piksel (12 MP)

// Jumlah data per halaman pada daftar catatan dan temuan
define('PER_PAGE', 10);

// Kolom yang dipilih (hindari SELECT *)
define('NOTE_COLUMNS', 'id, judul, nama_fitur, isi_catatan, dibuat_pada, diperbarui_pada');
define('FINDING_COLUMNS', 'id, note_id, nama_fitur, lokasi_halaman, kategori, keparahan, masalah, dampak, solusi, bukti_gambar, status, dibuat_pada, diperbarui_pada');

$db_host = 'localhost';
$db_user = 'root';
$db_pass = '0501';
$db_name = 'db_research_notes';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Tampilkan halaman error server. Halaman itu tidak memakai database,
// jadi tetap aman dipakai saat koneksi database bermasalah.
function show_error_page(int $code = 500): void
{
    if (headers_sent()) {
        echo 'Terjadi kesalahan pada server. Silakan coba lagi.';
        return;
    }

    $error_code = $code; // dibaca oleh error/50x.php
    require __DIR__ . '/../error/50x.php';
}

// Exception yang tidak tertangkap (mis. query gagal) ditangani di satu tempat:
// detail dicatat ke log, pengguna hanya melihat pesan umum.
set_exception_handler(function (Throwable $e): void {
    error_log(sprintf('Uncaught %s: %s di %s:%d', get_class($e), $e->getMessage(), $e->getFile(), $e->getLine()));
    show_error_page(500);
});

try {
    $conn = mysqli_connect($db_host, $db_user, $db_pass, $db_name);
    mysqli_set_charset($conn, 'utf8mb4');
} catch (mysqli_sql_exception $e) {
    error_log('Koneksi DB gagal: ' . $e->getMessage());
    show_error_page(503);
    exit;
}

// Deteksi HTTPS, termasuk di belakang reverse proxy jika TRUST_PROXY = true.
function is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        return true;
    }
    if ((int) ($_SERVER['SERVER_PORT'] ?? 0) === 443) {
        return true;
    }
    if (TRUST_PROXY) {
        $proto = explode(',', $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')[0];
        return strtolower(trim($proto)) === 'https';
    }
    return false;
}

// Atribut cookie session (dipakai saat membuat dan menghapus cookie).
function session_cookie_options(): array
{
    return [
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => is_https(),
    ];
}

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(session_cookie_options());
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

// Panjang teks dalam karakter UTF-8 (fallback jika mbstring tidak aktif).
function text_len(string $text): int
{
    return function_exists('mb_strlen')
        ? mb_strlen($text, 'UTF-8')
        : (int) preg_match_all('/./us', $text);
}

// Ambil keyword pencarian dan potong sesuai batas panjang.
function clean_keyword(?string $raw): string
{
    $keyword = trim($raw ?? '');
    $max     = INPUT_LIMIT['keyword'];

    if (text_len($keyword) <= $max) {
        return $keyword;
    }
    return function_exists('mb_substr')
        ? mb_substr($keyword, 0, $max, 'UTF-8')
        : substr($keyword, 0, $max);
}

// Escape karakter khusus LIKE (% _ \) agar dicari sebagai teks biasa.
function like_escape(string $text): string
{
    return addcslashes($text, '%_\\');
}

// Nomor halaman dari ?page= (minimal 1).
function current_page(): int
{
    $page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
    return ($page && $page > 0) ? $page : 1;
}

// Navigasi halaman. $query = parameter GET lain yang harus dipertahankan (filter, pencarian).
function render_pagination(int $page, int $total_pages, array $query = []): string
{
    if ($total_pages <= 1) {
        return '';
    }

    unset($query['page']);
    $query = array_filter($query, fn($v) => $v !== '' && $v !== null);
    $link  = fn(int $p): string => esc('?' . http_build_query($query + ['page' => $p]));

    $html = '<nav class="pagination no-print" aria-label="Navigasi halaman">';

    $html .= $page > 1
        ? '<a class="page-link" href="' . $link($page - 1) . '" aria-label="Halaman sebelumnya">&lsaquo;</a>'
        : '<span class="page-link is-disabled">&lsaquo;</span>';

    $prev = 0;
    for ($i = 1; $i <= $total_pages; $i++) {
        if ($i !== 1 && $i !== $total_pages && abs($i - $page) > 2) {
            continue;
        }
        if ($i - $prev > 1) {
            $html .= '<span class="page-gap">&hellip;</span>';
        }
        $html .= $i === $page
            ? '<span class="page-link is-active" aria-current="page">' . $i . '</span>'
            : '<a class="page-link" href="' . $link($i) . '">' . $i . '</a>';
        $prev = $i;
    }

    $html .= $page < $total_pages
        ? '<a class="page-link" href="' . $link($page + 1) . '" aria-label="Halaman berikutnya">&rsaquo;</a>'
        : '<span class="page-link is-disabled">&rsaquo;</span>';

    return $html . '</nav>';
}

// Decode lalu simpan ulang gambar: membuang metadata (EXIF) dan data tersembunyi.
// Mengembalikan true jika berhasil, false jika gagal, null jika GD tidak tersedia.
function reencode_image(string $src, string $mime, string $dest, int $square = 0): ?bool
{
    if (!function_exists('imagecreatefromstring')) {
        return null;
    }

    $data  = @file_get_contents($src);
    $image = $data === false ? false : @imagecreatefromstring($data);
    unset($data);

    if ($image === false) {
        return false;
    }

    // Foto profil: potong persegi dari tengah lalu perkecil ke $square piksel
    if ($square > 0) {
        $w     = imagesx($image);
        $h     = imagesy($image);
        $side  = min($w, $h);
        $thumb = imagecreatetruecolor($square, $square);
        imagealphablending($thumb, false);
        imagesavealpha($thumb, true);
        imagefill($thumb, 0, 0, imagecolorallocatealpha($thumb, 0, 0, 0, 127));
        imagecopyresampled($thumb, $image, 0, 0, intdiv($w - $side, 2), intdiv($h - $side, 2), $square, $square, $side, $side);
        $image = $thumb;
        unset($thumb);
    }

    switch ($mime) {
        case 'image/jpeg':
            $ok = imagejpeg($image, $dest, 85);
            break;
        case 'image/png':
            imagealphablending($image, false);
            imagesavealpha($image, true);
            $ok = imagepng($image, $dest, 6);
            break;
        case 'image/webp':
            if (!function_exists('imagewebp')) {
                return null;
            }
            imagealphablending($image, false);
            imagesavealpha($image, true);
            $ok = imagewebp($image, $dest, 85);
            break;
        default:
            $ok = false;
    }

    unset($image);
    return $ok;
}

// Helper: validasi & simpan gambar unggahan secara aman.
// $square > 0 memotong gambar jadi persegi dan memperkecilnya (dipakai untuk foto profil).
function upload_screenshot(array $file, string $dir = UPLOAD_DIR, int $square = 0): array
{
    $error_code = $file['error'] ?? UPLOAD_ERR_NO_FILE;

    if ($error_code === UPLOAD_ERR_NO_FILE) {
        return ['filename' => null, 'error' => null];
    }

    if ($error_code === UPLOAD_ERR_INI_SIZE || $error_code === UPLOAD_ERR_FORM_SIZE) {
        return ['filename' => null, 'error' => 'Ukuran gambar melebihi batas server (upload_max_filesize: ' . ini_get('upload_max_filesize') . ').'];
    }

    if ($error_code !== UPLOAD_ERR_OK) {
        return ['filename' => null, 'error' => 'Gagal mengunggah gambar, silakan coba lagi.'];
    }

    $tmp_path = $file['tmp_name'] ?? '';
    if ($tmp_path === '' || !is_uploaded_file($tmp_path)) {
        return ['filename' => null, 'error' => 'File unggahan tidak valid.'];
    }

    if (($file['size'] ?? 0) <= 0 || $file['size'] > UPLOAD_MAX_BYTES) {
        return ['filename' => null, 'error' => 'Ukuran gambar wajib di bawah ' . (UPLOAD_MAX_BYTES / 1024 / 1024) . ' MB.'];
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

    // 2. Cek MIME asli dari isi file 
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = (string) $finfo->file($tmp_path);
    unset($finfo);

    if (!isset($allowed_ext[$mime]) || !in_array($ext, $allowed_ext[$mime], true)) {
        return ['filename' => null, 'error' => 'Format gambar harus JPG, PNG, atau WEBP asli.'];
    }

    // 3. Pastikan file benar-benar gambar, tipenya sama dengan MIME, dan dimensinya wajar
    $image_info = @getimagesize($tmp_path);
    if (
        $image_info === false
        || ($image_info[0] ?? 0) <= 0
        || ($image_info[1] ?? 0) <= 0
        || ($image_info['mime'] ?? '') !== $mime
    ) {
        return ['filename' => null, 'error' => 'File yang diunggah bukan gambar yang valid.'];
    }

    if (
        $image_info[0] > UPLOAD_MAX_SIDE
        || $image_info[1] > UPLOAD_MAX_SIDE
        || $image_info[0] * $image_info[1] > UPLOAD_MAX_PIXELS
    ) {
        return ['filename' => null, 'error' => 'Dimensi gambar terlalu besar (maks. ' . UPLOAD_MAX_SIDE . ' piksel per sisi dan 12 megapiksel).'];
    }

    // Pastikan folder upload tersedia dan bisa ditulis
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        return ['filename' => null, 'error' => 'Folder upload tidak dapat dibuat.'];
    }
    if (!is_writable($dir)) {
        return ['filename' => null, 'error' => 'Folder upload tidak memiliki izin tulis.'];
    }

    // 4. Buat nama acak tanpa menyisakan nama file asli dari user
    $new_filename = bin2hex(random_bytes(16)) . '.' . $save_ext[$mime];
    $destination  = $dir . $new_filename;

    // 5. Simpan ulang lewat GD. Jika GD tidak aktif, file dipindahkan apa adanya.
    $saved = reencode_image($tmp_path, $mime, $destination, $square);
    if ($saved === null) {
        error_log('Upload: GD tidak tersedia, gambar disimpan tanpa re-encode.');
        $saved = move_uploaded_file($tmp_path, $destination);
    }

    if (!$saved) {
        if (is_file($destination) && !unlink($destination)) {
            error_log('Upload: gagal menghapus file sisa ' . $destination);
        }
        return ['filename' => null, 'error' => 'Gagal memproses atau menyimpan file gambar.'];
    }

    if (!chmod($destination, 0644)) {
        error_log('Upload: gagal mengubah izin file ' . $destination);
    }

    return ['filename' => $new_filename, 'error' => null];
}

// Helper: hapus file screenshot lama secara aman
function delete_screenshot(?string $filename, string $dir = UPLOAD_DIR): void
{
    if (empty($filename)) {
        return;
    }

    // Hanya nama buatan sistem ini: 32 karakter hex + ekstensi gambar.
    if (!preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $filename)) {
        error_log('delete_screenshot: nama file tidak valid dilewati: ' . $filename);
        return;
    }

    $full_path = $dir . $filename;

    if (is_file($full_path) && !unlink($full_path)) {
        error_log('delete_screenshot: gagal menghapus ' . $full_path);
    }
}