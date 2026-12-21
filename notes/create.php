<?php

/**
 * @var mysqli $conn
 */

require_once __DIR__ . '/../includes/auth.php';

$page_title  = 'Tambah Catatan';
$active_menu = 'notes';
$user_id     = (int) $_SESSION['user_id'];

$error       = '';
$judul       = '';
$nama_fitur  = '';
$isi_catatan = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $judul       = trim($_POST['judul'] ?? '');
    $nama_fitur  = trim($_POST['nama_fitur'] ?? '');
    $isi_catatan = trim($_POST['isi_catatan'] ?? '');

    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Token form tidak valid, muat ulang halaman.';
    } elseif ($judul === '' || $nama_fitur === '' || $isi_catatan === '') {
        $error = 'Semua kolom wajib diisi.';
    } elseif (
        text_len($judul) > INPUT_LIMIT['judul']
        || text_len($nama_fitur) > INPUT_LIMIT['nama_fitur']
    ) {
        $error = 'Judul maksimal 255 karakter dan nama fitur maksimal 100 karakter.';
    } elseif (text_len($isi_catatan) > INPUT_LIMIT['isi_catatan']) {
        $error = 'Isi catatan maksimal 10.000 karakter.';
    } else {
        try {
            $sql  = 'INSERT INTO notes (user_id, judul, nama_fitur, isi_catatan) VALUES (?, ?, ?, ?)';
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 'isss', $user_id, $judul, $nama_fitur, $isi_catatan);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            $_SESSION['flash_success'] = 'Catatan berhasil ditambahkan.';
            header('Location: ' . BASE_URL . '/notes/index.php');
            exit;
        } catch (mysqli_sql_exception $e) {
            error_log('Insert note gagal: ' . $e->getMessage());
            $error = 'Gagal menyimpan catatan, silakan coba lagi.';
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<section class="card">
    <?php if ($error !== ''): ?>
        <div class="alert-error"><?= esc($error) ?></div>
    <?php endif; ?>

    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= esc(csrf_token()) ?>">

        <label for="judul">Judul Catatan</label>
        <input type="text" id="judul" name="judul" maxlength="255" value="<?= esc($judul) ?>" required>

        <label for="nama_fitur">Nama Fitur</label>
        <input type="text" id="nama_fitur" name="nama_fitur" maxlength="100" value="<?= esc($nama_fitur) ?>" required>

        <label for="isi_catatan">Isi Catatan Observasi</label>
        <textarea id="isi_catatan" name="isi_catatan" rows="7" required><?= esc($isi_catatan) ?></textarea>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Simpan</button>
            <a href="<?= esc(BASE_URL) ?>/notes/index.php" class="btn btn-secondary">Batal</a>
        </div>
    </form>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>