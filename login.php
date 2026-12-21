<?php
require_once __DIR__ . '/config/database.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/dashboard/index.php');
    exit;
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token    = $_POST['csrf_token'] ?? '';
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!verify_csrf($token)) {
        $error = 'Sesi form tidak valid, silakan muat ulang halaman.';
    } elseif ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } elseif (
        text_len($username) > INPUT_LIMIT['username']
        || text_len($password) > INPUT_LIMIT['password']
    ) {
        $error = 'Username atau password salah.';
    } else {
        $user = null;

        try {
            $sql  = 'SELECT id, nama, username, password, foto_profil FROM users WHERE username = ? LIMIT 1';
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 's', $username);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $user   = mysqli_fetch_assoc($result);
            mysqli_stmt_close($stmt);
        } catch (mysqli_sql_exception $e) {
            error_log('Query login gagal: ' . $e->getMessage());
            $error = 'Terjadi gangguan pada server, silakan coba lagi.';
        }

        if ($error === '') {
            if ($user && password_verify($password, $user['password'])) {
                session_regenerate_id(true);

                $_SESSION['user_id']  = (int) $user['id'];
                $_SESSION['nama']     = $user['nama'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['foto_profil'] = $user['foto_profil'];

                unset($_SESSION['csrf_token']);

                header('Location: ' . BASE_URL . '/dashboard/index.php');
                exit;
            }

            $error = 'Username atau password salah.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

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
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='9' fill='%231B6B63'/%3E%3Cpath d='M10 16.5l4 4 8-9' fill='none' stroke='%23fff' stroke-width='3' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= esc(BASE_URL) ?>/assets/css/style.css">
    <title>Login - Research Notes</title>
</head>

<body class="login-page">
    <button type="button" class="theme-btn theme-fixed" data-theme-toggle aria-label="Ganti tema gelap atau terang">
        <svg class="i-moon" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z" />
        </svg>
        <svg class="i-sun" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
            <circle cx="12" cy="12" r="4" />
            <path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4" />
        </svg>
    </button>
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
    <div class="login-shell">
        <aside class="login-aside">
            <h2>Catatan riset untuk <?= esc(TARGET_APP) ?></h2>
            <p>Catat temuan, lacak statusnya, lalu cetak jadi laporan.</p>
        </aside>
        <main class="login-card">
            <h1>Research Notes</h1>
            <p>Laporan Analisis: <?= esc(TARGET_APP) ?></p>

            <?php if ($error !== ''): ?>
                <div class="alert-error"><?= esc($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="<?= esc(BASE_URL . '/login.php') ?>">
                <input type="hidden" name="csrf_token" value="<?= esc(csrf_token()) ?>">

                <label for="username">Username</label>
                <input
                    type="text"
                    id="username"
                    name="username"
                    value="<?= esc($username) ?>"
                    autocomplete="username"
                    placeholder="Masukkan username"
                    required>

                <label for="password">Password</label>
                <div class="password-field">
                    <input
                        type="password"
                        id="password"
                        name="password"
                        autocomplete="current-password"
                        placeholder="Masukkan password"
                        required>
                    <button type="button" class="toggle-pass" data-toggle-password="password" aria-label="Tampilkan password" aria-pressed="false">
                        <svg class="i-on" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z" />
                            <circle cx="12" cy="12" r="3" />
                        </svg>
                        <svg class="i-off" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M3 3l18 18M10.6 5.1A10.6 10.6 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-3.2 4M6.5 6.5C3.6 8.3 2 12 2 12s3.6 7 10 7c1.7 0 3.2-.4 4.5-1M9.9 9.9a3 3 0 0 0 4.2 4.2" />
                        </svg>
                    </button>
                </div>

                <button type="submit">Masuk</button>
            </form>
        </main>
    </div>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
    <script src="<?= esc(BASE_URL) ?>/assets/js/app.js"></script>
</body>

</html>