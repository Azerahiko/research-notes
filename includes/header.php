<?php
$page_title  = $page_title ?? 'Research Notes';
$active_menu = $active_menu ?? '';

$user_name = trim((string) ($_SESSION['nama'] ?? 'User'));
$initial   = $user_name !== ''
    ? (function_exists('mb_substr')
        ? mb_strtoupper(mb_substr($user_name, 0, 1, 'UTF-8'), 'UTF-8')
        : strtoupper(substr($user_name, 0, 1)))
    : 'U';
    $avatar = (string) ($_SESSION['foto_profil'] ?? '');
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
    <title><?= esc($page_title) ?> - Research Notes</title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='9' fill='%231B6B63'/%3E%3Cpath d='M10 16.5l4 4 8-9' fill='none' stroke='%23fff' stroke-width='3' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= esc(BASE_URL) ?>/assets/css/style.css">
</head>

<body>
    <div class="app-layout">
        <div class="waves waves-app no-print" aria-hidden="true">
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
        <div class="scrim no-print" id="scrim"></div>
        <?php require_once __DIR__ . '/sidebar.php'; ?>

        <div class="main-area">
            <header class="topbar no-print">
                <button type="button" class="menu-btn" id="menuBtn" aria-label="Buka menu" aria-expanded="false">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                        <path d="M4 7h16M4 12h16M4 17h16" />
                    </svg>
                </button>
                <h1 class="topbar-title"><?= esc($page_title) ?></h1>
                <button type="button" class="notification-btn" id="notificationButton"
                    data-notification-user="<?= (int) ($_SESSION['user_id'] ?? 0) ?>"
                    aria-label="Riwayat notifikasi" aria-haspopup="dialog" aria-controls="notificationHistory" aria-expanded="false">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9Z" />
                        <path d="M10 21h4" />
                    </svg>
                    <span class="notification-count" id="notificationCount" hidden></span>
                </button>
                <button type="button" class="theme-btn" data-theme-toggle aria-label="Ganti tema gelap atau terang">
                    <svg class="i-moon" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z" />
                    </svg>
                    <svg class="i-sun" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="4" />
                        <path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4" />
                    </svg>
                </button>
                <a href="<?= esc(BASE_URL) ?>/settings/index.php" class="topbar-user" title="Pengaturan akun">
                    <?php if ($avatar !== ''): ?>
                        <img class="user-avatar" src="<?= esc(BASE_URL . '/settings/avatar.php?v=' . substr($avatar, 0, 8)) ?>" alt="">
                    <?php else: ?>
                        <span class="user-avatar" aria-hidden="true"><?= esc($initial) ?></span>
                    <?php endif; ?>
                    <span>Halo, <?= esc($user_name) ?></span>
                </a>
            </header>

            <main class="content">