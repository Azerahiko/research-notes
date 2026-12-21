<?php

/**
 * @var mysqli $conn
 */

require_once __DIR__ . '/../includes/auth.php';

$page_title  = 'Edit Catatan';
$active_menu = 'notes';
$user_id     = (int) $_SESSION['user_id'];

$id   = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$note = null;

if ($id && $id > 0) {
    $stmt = mysqli_prepare($conn, 'SELECT ' . NOTE_COLUMNS . ' FROM notes WHERE id = ? AND user_id = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 'ii', $id, $user_id);
    mysqli_stmt_execute($stmt);
    $note = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
}

$error = '';

if (!$note) {
    http_response_code(404);
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $judul       = trim($_POST['judul'] ?? '');
    $nama_fitur  = trim($_POST['nama_fitur'] ?? '');
    $isi_catatan = trim($_POST['isi_catatan'] ?? '');

    // Simpan nilai ketikan terbaru 
    $note['judul']       = $judul;
    $note['nama_fitur']  = $nama_fitur;
    $note['isi_catatan'] = $isi_catatan;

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
            $sql  = 'UPDATE notes SET judul = ?, nama_fitur = ?, isi_catatan = ? WHERE id = ? AND user_id = ?';
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 'sssii', $judul, $nama_fitur, $isi_catatan, $id, $user_id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            $_SESSION['flash_success'] = 'Catatan berhasil diperbarui.';
            header('Location: ' . BASE_URL . '/notes/detail.php?id=' . $id);
            exit;
        } catch (mysqli_sql_exception $e) {
            error_log('Update note gagal: ' . $e->getMessage());
            $error = 'Gagal memperbarui catatan, silakan coba lagi.';
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<section class="card">
    <?php if (!$note): ?>
        <p>Catatan tidak ditemukan.</p>
        <br>
        <a href="<?= esc(BASE_URL) ?>/notes/index.php" class="btn btn-secondary">Kembali</a>
    <?php else: ?>
        <?php if ($error !== ''): ?>
            <div class="alert-error"><?= esc($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= esc(csrf_token()) ?>">

            <label for="judul">Judul Catatan</label>
            <input type="text" id="judul" name="judul" maxlength="255" value="<?= esc($note['judul']) ?>" required>

            <label for="nama_fitur">Nama Fitur</label>
            <input type="text" id="nama_fitur" name="nama_fitur" maxlength="100" value="<?= esc($note['nama_fitur']) ?>" required>

            <label for="isi_catatan">Isi Catatan Observasi</label>
            <textarea id="isi_catatan" name="isi_catatan" rows="7" required><?= esc($note['isi_catatan']) ?></textarea>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                <a href="<?= esc(BASE_URL . '/notes/detail.php?id=' . (int) $note['id']) ?>" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>