<?php

/**
 * Halaman error server (500, 502, 503, 504, dan lainnya).
 */

$code = (int) ($error_code ?? 0);
if ($code < 500) {
    $code = (int) ($_SERVER['REDIRECT_STATUS'] ?? 0);
}
if ($code < 500) {
    $code = (int) ($_GET['code'] ?? 0);
}
if ($code < 500 || $code > 599) {
    $code = 500;
}

$messages = [
    500 => ['Terjadi Kesalahan pada Server', 'Ada masalah di sisi server saat memproses permintaanmu. Coba muat ulang beberapa saat lagi.'],
    501 => ['Fitur Belum Didukung', 'Server belum mendukung permintaan ini.'],
    502 => ['Gateway Bermasalah', 'Server menerima jawaban yang tidak valid dari server lain. Coba lagi dalam beberapa saat.'],
    503 => ['Layanan Sedang Tidak Tersedia', 'Aplikasi sedang dalam perbaikan atau tidak dapat terhubung ke database. Coba lagi dalam beberapa menit.'],
    504 => ['Waktu Gateway Habis', 'Server terlalu lama menunggu jawaban dari server lain. Coba lagi dalam beberapa saat.'],
];
[$title, $description] = $messages[$code] ?? ['Terjadi Kesalahan pada Server', 'Ada masalah di sisi server. Coba muat ulang beberapa saat lagi.'];

// Folder aplikasi: BASE_URL jika config sudah dimuat, kalau tidak dihitung dari lokasi file ini.
$base = defined('BASE_URL')
    ? BASE_URL
    : rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'], 2)), '/');

$h = static fn(string $text): string => htmlspecialchars($text, ENT_QUOTES, 'UTF-8');

http_response_code($code);
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');
if ($code === 503) {
    header('Retry-After: 120');
}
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

    <main class="error-card is-server">
        <div class="error-code"><?= $code ?></div>
        <h1><?= $h($title) ?></h1>
        <p><?= $h($description) ?></p>

        <div class="error-actions">
            <button type="button" class="btn btn-primary" onclick="location.reload()">Coba Lagi</button>
            <a href="<?= $h($base) ?>/index.php" class="btn btn-secondary">Ke Halaman Utama</a>
        </div>
        <small class="error-note">Jika masalah berlanjut, hubungi administrator.</small>
    </main>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
    <script src="<?= $h($base) ?>/assets/js/app.js"></script>
</body>

</html>