<?php

/**
 * Pengaturan akun: foto profil, nama, username, dan password.
 * @var mysqli $conn
 */

require_once __DIR__ . '/../includes/auth.php';

$page_title  = 'Pengaturan Akun';
$active_menu = 'settings';
$user_id     = (int) $_SESSION['user_id'];

$flash_success = $_SESSION['flash_success'] ?? '';
unset($_SESSION['flash_success']);

// Data user saat ini
$stmt = mysqli_prepare($conn, 'SELECT id, nama, username, foto_profil FROM users WHERE id = ? LIMIT 1');
mysqli_stmt_bind_param($stmt, 'i', $user_id);
mysqli_stmt_execute($stmt);
$me = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$me) {
    // Akun sudah tidak ada: akhiri session
    $_SESSION = [];
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

// Cocokkan password yang diketik dengan hash di database
function current_password_ok(mysqli $conn, int $user_id, string $plain): bool
{
    $stmt = mysqli_prepare($conn, 'SELECT password FROM users WHERE id = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 'i', $user_id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    return $row && password_verify($plain, $row['password']);
}

// Kolom password dengan tombol lihat atau sembunyikan
function password_input(string $id, string $name, string $autocomplete, string $placeholder, int $maxlength): void
{
?>
    <div class="password-field">
        <input type="password" id="<?= esc($id) ?>" name="<?= esc($name) ?>"
            autocomplete="<?= esc($autocomplete) ?>" placeholder="<?= esc($placeholder) ?>"
            maxlength="<?= $maxlength ?>" required>
        <button type="button" class="toggle-pass" data-toggle-password="<?= esc($id) ?>"
            aria-label="Tampilkan password" aria-pressed="false">
            <svg class="i-on" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z" />
                <circle cx="12" cy="12" r="3" />
            </svg>
            <svg class="i-off" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M3 3l18 18M10.6 5.1A10.6 10.6 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-3.2 4M6.5 6.5C3.6 8.3 2 12 2 12s3.6 7 10 7c1.7 0 3.2-.4 4.5-1M9.9 9.9a3 3 0 0 0 4.2 4.2" />
            </svg>
        </button>
    </div>
<?php
}

$errors         = ['umum' => '', 'foto' => '', 'nama' => '', 'username' => '', 'password' => ''];
$nama_input     = $me['nama'];
$username_input = $me['username'];

$sections = [
    'foto'       => 'foto',
    'hapus_foto' => 'foto',
    'nama'       => 'nama',
    'username'   => 'username',
    'password'   => 'password',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action   = (string) ($_POST['action'] ?? '');
    $section  = $sections[$action] ?? 'umum';
    $new_file = null;

    if (empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        $errors['foto'] = 'Ukuran total unggahan melebihi batas server (post_max_size: ' . ini_get('post_max_size') . ').';
    } elseif (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors['umum'] = 'Token form tidak valid, muat ulang halaman.';
    } elseif ($section === 'umum') {
        $errors['umum'] = 'Aksi tidak dikenal.';
    } else {
        try {
            switch ($action) {
                case 'foto':
                    // Foto dipotong persegi dan diperkecil menjadi 256 x 256 px
                    $upload = upload_screenshot($_FILES['foto'] ?? [], AVATAR_DIR, 256);

                    if ($upload['error'] !== null) {
                        $errors['foto'] = $upload['error'];
                    } elseif ($upload['filename'] === null) {
                        $errors['foto'] = 'Pilih file foto terlebih dahulu.';
                    } else {
                        $new_file = $upload['filename'];

                        $stmt = mysqli_prepare($conn, 'UPDATE users SET foto_profil = ? WHERE id = ?');
                        mysqli_stmt_bind_param($stmt, 'si', $new_file, $user_id);
                        mysqli_stmt_execute($stmt);
                        mysqli_stmt_close($stmt);

                        delete_screenshot($me['foto_profil'], AVATAR_DIR);
                        $_SESSION['foto_profil']   = $new_file;
                        $_SESSION['flash_success'] = 'Foto profil berhasil diperbarui.';
                        header('Location: ' . BASE_URL . '/settings/index.php');
                        exit;
                    }
                    break;

                case 'hapus_foto':
                    $stmt = mysqli_prepare($conn, 'UPDATE users SET foto_profil = NULL WHERE id = ?');
                    mysqli_stmt_bind_param($stmt, 'i', $user_id);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);

                    delete_screenshot($me['foto_profil'], AVATAR_DIR);
                    unset($_SESSION['foto_profil']);
                    $_SESSION['flash_success'] = 'Foto profil dihapus.';
                    header('Location: ' . BASE_URL . '/settings/index.php');
                    exit;

                case 'nama':
                    $nama_input = trim($_POST['nama'] ?? '');

                    if ($nama_input === '') {
                        $errors['nama'] = 'Nama wajib diisi.';
                    } elseif (text_len($nama_input) > INPUT_LIMIT['nama']) {
                        $errors['nama'] = 'Nama maksimal 100 karakter.';
                    } else {
                        $stmt = mysqli_prepare($conn, 'UPDATE users SET nama = ? WHERE id = ?');
                        mysqli_stmt_bind_param($stmt, 'si', $nama_input, $user_id);
                        mysqli_stmt_execute($stmt);
                        mysqli_stmt_close($stmt);

                        $_SESSION['nama']          = $nama_input;
                        $_SESSION['flash_success'] = 'Nama berhasil diperbarui.';
                        header('Location: ' . BASE_URL . '/settings/index.php');
                        exit;
                    }
                    break;

                case 'username':
                    $username_input = trim($_POST['username'] ?? '');
                    $current        = (string) ($_POST['current_password'] ?? '');

                    if ($username_input === '' || $current === '') {
                        $errors['username'] = 'Username baru dan password saat ini wajib diisi.';
                    } elseif (!preg_match('/^[A-Za-z0-9_.]{3,50}$/', $username_input)) {
                        $errors['username'] = 'Username 3 sampai 50 karakter: huruf, angka, titik, atau underscore.';
                    } elseif ($username_input === $me['username']) {
                        $errors['username'] = 'Username baru sama dengan yang sekarang.';
                    } elseif (!current_password_ok($conn, $user_id, $current)) {
                        $errors['username'] = 'Password saat ini salah.';
                    } else {
                        // Username duplikat ditolak oleh UNIQUE di database (lihat catch di bawah)
                        $stmt = mysqli_prepare($conn, 'UPDATE users SET username = ? WHERE id = ?');
                        mysqli_stmt_bind_param($stmt, 'si', $username_input, $user_id);
                        mysqli_stmt_execute($stmt);
                        mysqli_stmt_close($stmt);

                        $_SESSION['username']      = $username_input;
                        $_SESSION['flash_success'] = 'Username berhasil diperbarui.';
                        header('Location: ' . BASE_URL . '/settings/index.php');
                        exit;
                    }
                    break;

                case 'password':
                    $current = (string) ($_POST['current_password'] ?? '');
                    $new     = (string) ($_POST['new_password'] ?? '');
                    $confirm = (string) ($_POST['confirm_password'] ?? '');

                    if ($current === '' || $new === '' || $confirm === '') {
                        $errors['password'] = 'Semua kolom password wajib diisi.';
                    } elseif (strlen($new) < 8) {
                        $errors['password'] = 'Password baru minimal 8 karakter.';
                    } elseif (strlen($new) > 72) {
                        // bcrypt hanya memakai 72 byte pertama
                        $errors['password'] = 'Password baru maksimal 72 karakter.';
                    } elseif ($new !== $confirm) {
                        $errors['password'] = 'Konfirmasi password tidak cocok.';
                    } elseif ($new === $current) {
                        $errors['password'] = 'Password baru harus berbeda dari password saat ini.';
                    } elseif (!current_password_ok($conn, $user_id, $current)) {
                        $errors['password'] = 'Password saat ini salah.';
                    } else {
                        $hash = password_hash($new, PASSWORD_DEFAULT);

                        $stmt = mysqli_prepare($conn, 'UPDATE users SET password = ? WHERE id = ?');
                        mysqli_stmt_bind_param($stmt, 'si', $hash, $user_id);
                        mysqli_stmt_execute($stmt);
                        mysqli_stmt_close($stmt);

                        session_regenerate_id(true);
                        $_SESSION['flash_success'] = 'Password berhasil diubah.';
                        header('Location: ' . BASE_URL . '/settings/index.php');
                        exit;
                    }
                    break;
            }
        } catch (mysqli_sql_exception $e) {
            // Hapus file foto baru yang sudah terlanjur tersimpan
            if ($new_file !== null) {
                delete_screenshot($new_file, AVATAR_DIR);
            }

            if ($e->getCode() === 1062) {
                $errors['username'] = 'Username sudah dipakai.';
            } else {
                error_log('Pengaturan akun gagal: ' . $e->getMessage());
                $errors[$section] = 'Terjadi gangguan pada server, silakan coba lagi.';
            }
        }
    }
}

require_once __DIR__ . '/../includes/header.php';

$my_avatar = (string) ($me['foto_profil'] ?? '');
?>

<?php if ($flash_success !== ''): ?>
    <div class="alert-success"><?= esc($flash_success) ?></div>
<?php endif; ?>

<?php if ($errors['umum'] !== ''): ?>
    <div class="alert-error"><?= esc($errors['umum']) ?></div>
<?php endif; ?>

<div class="settings-grid">
    <section class="card settings-card avatar-card">
        <h3>Foto Profil</h3>

        <?php if ($my_avatar !== ''): ?>
            <img class="avatar-lg" src="<?= esc(BASE_URL . '/settings/avatar.php?v=' . substr($my_avatar, 0, 8)) ?>" alt="Foto profil">
        <?php else: ?>
            <span class="avatar-lg" aria-hidden="true"><?= esc($initial) ?></span>
        <?php endif; ?>
        <p class="avatar-name"><?= esc($me['nama']) ?></p>
        <small>@<?= esc($me['username']) ?></small>

        <?php if ($errors['foto'] !== ''): ?>
            <div class="alert-error"><?= esc($errors['foto']) ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= esc(csrf_token()) ?>">
            <input type="hidden" name="action" value="foto">

            <label for="foto">Pilih foto baru</label>
            <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp" required>
            <p class="field-hint">JPG, PNG, atau WEBP, maksimal 2 MB. Foto dipotong persegi otomatis.</p>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Simpan Foto</button>
            </div>
        </form>

        <?php if ($my_avatar !== ''): ?>
            <form method="POST" class="remove-photo"
                data-confirm
                data-confirm-title="Hapus foto profil?"
                data-confirm-message="Foto profil akan dihapus dan avatar kembali ke tampilan awal.">
                <input type="hidden" name="csrf_token" value="<?= esc(csrf_token()) ?>">
                <input type="hidden" name="action" value="hapus_foto">
                <button type="submit" class="btn btn-danger btn-sm">Hapus Foto</button>
            </form>
        <?php endif; ?>
    </section>

    <div class="settings-col">
        <section class="card settings-card">
            <h3>Nama</h3>
            <p class="field-hint">Nama yang tampil di sapaan dan laporan.</p>

            <?php if ($errors['nama'] !== ''): ?>
                <div class="alert-error"><?= esc($errors['nama']) ?></div>
            <?php endif; ?>

            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= esc(csrf_token()) ?>">
                <input type="hidden" name="action" value="nama">

                <label for="nama">Nama lengkap</label>
                <input type="text" id="nama" name="nama" maxlength="100" value="<?= esc($nama_input) ?>" required>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Simpan Nama</button>
                </div>
            </form>
        </section>

        <section class="card settings-card">
            <h3>Username</h3>
            <p class="field-hint">Dipakai untuk login. Perubahan perlu konfirmasi password saat ini.</p>

            <?php if ($errors['username'] !== ''): ?>
                <div class="alert-error"><?= esc($errors['username']) ?></div>
            <?php endif; ?>

            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= esc(csrf_token()) ?>">
                <input type="hidden" name="action" value="username">

                <label for="username">Username baru</label>
                <input type="text" id="username" name="username" maxlength="50" autocomplete="username"
                    value="<?= esc($username_input) ?>" required>

                <label for="current_password_u">Password saat ini</label>
                <?php password_input('current_password_u', 'current_password', 'current-password', 'Masukkan password saat ini', 255); ?>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Simpan Username</button>
                </div>
            </form>
        </section>

        <section class="card settings-card">
            <h3>Password</h3>
            <p class="field-hint">Minimal 8 karakter, maksimal 72 karakter.</p>

            <?php if ($errors['password'] !== ''): ?>
                <div class="alert-error"><?= esc($errors['password']) ?></div>
            <?php endif; ?>

            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= esc(csrf_token()) ?>">
                <input type="hidden" name="action" value="password">

                <label for="current_password_p">Password saat ini</label>
                <?php password_input('current_password_p', 'current_password', 'current-password', 'Masukkan password saat ini', 255); ?>

                <label for="new_password">Password baru</label>
                <?php password_input('new_password', 'new_password', 'new-password', 'Masukkan password baru', 72); ?>

                <label for="confirm_password">Ulangi password baru</label>
                <?php password_input('confirm_password', 'confirm_password', 'new-password', 'Ketik ulang password baru', 72); ?>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Ubah Password</button>
                </div>
            </form>
        </section>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>