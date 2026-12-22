<?php

/**
 * Halaman error 4xx (404, 403, 401, dan lainnya).
 */

$code = (int) ($_SERVER['REDIRECT_STATUS'] ?? 0);
if ($code < 400) {
    $code = (int) ($_GET['code'] ?? 404);
}

if ($code >= 500 && $code <= 599) {
    require __DIR__ . '/50x.php';
    exit;
}
if ($code < 400 || $code > 499) {
    $code = 404;
}

$messages = [
    400 => ['Permintaan Tidak Valid', 'Server tidak dapat memahami permintaan ini. Periksa kembali alamat atau data yang dikirim.'],
    401 => ['Perlu Login', 'Kamu perlu login terlebih dahulu untuk membuka halaman ini.'],
    403 => ['Akses Ditolak', 'Kamu tidak punya izin untuk membuka halaman atau file ini.'],
    404 => ['Halaman Tidak Ditemukan', 'Alamat yang kamu buka tidak ada, sudah dipindahkan, atau salah ketik.'],
    405 => ['Metode Tidak Diizinkan', 'Halaman ini tidak menerima cara akses yang dipakai. Coba buka lewat tautan atau menu biasa.'],
    408 => ['Waktu Permintaan Habis', 'Permintaan terlalu lama dikirim. Periksa koneksi internetmu, lalu coba lagi.'],
    410 => ['Halaman Sudah Dihapus', 'Halaman yang kamu cari sudah dihapus dan tidak tersedia lagi.'],
    413 => ['Data Terlalu Besar', 'Data atau file yang dikirim melebihi batas yang diizinkan server.'],
    414 => ['Alamat Terlalu Panjang', 'Alamat yang dibuka terlalu panjang untuk diproses server.'],
    429 => ['Terlalu Banyak Permintaan', 'Kamu mengirim terlalu banyak permintaan dalam waktu singkat. Tunggu sebentar lalu coba lagi.'],
];
[$title, $description] = $messages[$code] ?? ['Permintaan Bermasalah', 'Permintaan ini tidak dapat diproses. Silakan kembali dan coba lagi.'];

$base = defined('BASE_URL')
    ? BASE_URL
    : rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'], 2)), '/');

$h = static fn(string $text): string => htmlspecialchars($text, ENT_QUOTES, 'UTF-8');

$primary_url   = $code === 401 ? $base . '/login.php' : $base . '/dashboard/index.php';
$primary_label = $code === 401 ? 'Ke Halaman Login' : 'Ke Dashboard';

http_response_code($code);
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script>
        (function() {
            try {
                var t = localStorage.getItem('rn-theme');
                if (t !== 'light' && t !== 'dark') {
                    t = matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'
                }
                document.documentElement.setAttribute('data-theme', t)
            } catch (e) {}
        })();
    </script>
    <meta name="robots" content="noindex">
    <title><?= $code ?> <?= $h($title) ?> - Research Notes</title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='9' fill='%231B6B63'/%3E%3Cpath d='M10 16.5l4 4 8-9' fill='none' stroke='%23fff' stroke-width='3' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= $h($base) ?>/assets/css/style.css">
</head>

<body class="error-page">
    <div class="waves" aria-hidden="true">
        <svg class="wave wave-1" viewBox="0 0 2880 320" preserveAspectRatio="none">
            <path d="M0 160C180 80 540 240 720 160C900 80 1260 240 1440 160C1620 80 1980 240 2160 160C2340 80 2700 240 2880 160V320H0Z" />
        </svg>
        <svg class="wave wave-2" viewBox="0 0 2880 320" preserveAspectRatio="none">
            <path d="M0 160C180 80 540 240 720 160C900 80 1260 240 1440 160C1620 80 1980 240 2160 160C2340 80 2700 240 2880 160V320H0Z" />
        </svg>
        <svg class="wave wave-3" viewBox="0 0 2880 320" preserveAspectRatio="none">
            <path d="M0 160C180 80 540 240 720 160C900 80 1260 240 1440 160C1620 80 1980 240 2160 160C2340 80 2700 240 2880 160V320H0Z" />
        </svg>
    </div>

    <main class="error-card">
        <div class="error-code"><?= $code ?></div>
        <h1><?= $h($title) ?></h1>
        <p><?= $h($description) ?></p>

        <div class="error-actions">
            <a href="<?= $h($primary_url) ?>" class="btn btn-primary"><?= $h($primary_label) ?></a>
            <button type="button" class="btn btn-secondary" data-home="<?= $h($primary_url) ?>"
                onclick="history.length > 1 ? history.back() : (location.href = this.dataset.home)">Kembali</button>
        </div>
    </main>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
    <script src="<?= $h($base) ?>/assets/js/app.js"></script>
</body>

</html>