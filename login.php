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
    } else {
        $sql  = 'SELECT id, nama, username, password FROM users WHERE username = ? LIMIT 1';
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 's', $username);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $user   = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

        if ($user && password_verify($password, $user['password'])) {
            // Cegah session fixation.
            session_regenerate_id(true);

            $_SESSION['user_id']  = (int) $user['id'];
            $_SESSION['nama']     = $user['nama'];
            $_SESSION['username'] = $user['username'];

            unset($_SESSION['csrf_token']);

            header('Location: ' . BASE_URL . '/dashboard/index.php');
            exit;
        }

        // Pesan umum biar username yang terdaftar nggak ketebak.
        $error = 'Username atau password salah.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Research Notes</title>
</head>

<body class="login-page">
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
                required>

            <label for="password">Password</label>
            <input
                type="password"
                id="password"
                name="password"
                autocomplete="current-password"
                required>

            <button type="submit">Masuk</button>
        </form>
    </main>
</body>

</html>