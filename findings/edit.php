<?php

/**
 * @var mysqli $conn
 */

require_once __DIR__ . '/../includes/auth.php';

$page_title  = 'Edit Temuan';
$active_menu = 'findings';
$user_id     = (int) $_SESSION['user_id'];

$allowed_kategori  = ['UI/UX', 'Sistem', 'Keamanan'];
$allowed_keparahan = ['Rendah', 'Sedang', 'Tinggi'];
$allowed_status    = ['Baru', 'Dianalisis', 'Selesai'];

$id      = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$finding = null;

if ($id && $id > 0) {
    $stmt = mysqli_prepare($conn, 'SELECT ' . FINDING_COLUMNS . ' FROM findings WHERE id = ? AND user_id = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 'ii', $id, $user_id);
    mysqli_stmt_execute($stmt);
    $finding = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
}

$notes_list = [];
if ($finding) {
    $stmt_notes = mysqli_prepare($conn, 'SELECT id, judul, nama_fitur FROM notes WHERE user_id = ? ORDER BY diperbarui_pada DESC');
    mysqli_stmt_bind_param($stmt_notes, 'i', $user_id);
    mysqli_stmt_execute($stmt_notes);
    $notes_list = mysqli_fetch_all(mysqli_stmt_get_result($stmt_notes), MYSQLI_ASSOC);
    mysqli_stmt_close($stmt_notes);
} else {
    http_response_code(404);
}

$error = '';

if ($finding && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        $error = 'Ukuran total unggahan melebihi batas server (post_max_size: ' . ini_get('post_max_size') . ').';
    } else {
        $old_gambar     = $finding['bukti_gambar'];
        $note_id_raw    = trim($_POST['note_id'] ?? '');
        $nama_fitur     = trim($_POST['nama_fitur'] ?? '');
        $lokasi_halaman = trim($_POST['lokasi_halaman'] ?? '');
        $kategori       = $_POST['kategori'] ?? '';
        $keparahan      = $_POST['keparahan'] ?? '';
        $status         = $_POST['status'] ?? '';
        $masalah        = trim($_POST['masalah'] ?? '');
        $dampak         = trim($_POST['dampak'] ?? '');
        $solusi         = trim($_POST['solusi'] ?? '');
        $hapus_gambar   = ($_POST['hapus_gambar'] ?? '') === '1';

        // Pertahankan ketikan user jika ada error validasi
        $finding['nama_fitur']     = $nama_fitur;
        $finding['lokasi_halaman'] = $lokasi_halaman;
        $finding['kategori']       = $kategori;
        $finding['keparahan']      = $keparahan;
        $finding['status']         = $status;
        $finding['masalah']        = $masalah;
        $finding['dampak']         = $dampak;
        $finding['solusi']         = $solusi;
        $finding['note_id']        = $note_id_raw !== '' ? $note_id_raw : null;

        if (!verify_csrf($_POST['csrf_token'] ?? '')) {
            $error = 'Token form tidak valid, muat ulang halaman.';
        } elseif ($nama_fitur === '' || $lokasi_halaman === '' || $masalah === '') {
            $error = 'Nama fitur, lokasi halaman, dan deskripsi masalah wajib diisi.';
        } elseif (
            text_len($nama_fitur) > INPUT_LIMIT['nama_fitur']
            || text_len($lokasi_halaman) > INPUT_LIMIT['lokasi_halaman']
        ) {
            $error = 'Nama fitur maksimal 100 karakter dan lokasi halaman maksimal 150 karakter.';
        } elseif (
            text_len($masalah) > INPUT_LIMIT['masalah']
            || text_len($dampak) > INPUT_LIMIT['dampak']
            || text_len($solusi) > INPUT_LIMIT['solusi']
        ) {
            $error = 'Deskripsi masalah, dampak, dan solusi masing-masing maksimal 5000 karakter.';
        } elseif (
            !in_array($kategori, $allowed_kategori, true)
            || !in_array($keparahan, $allowed_keparahan, true)
            || !in_array($status, $allowed_status, true)
        ) {
            $error = 'Pilihan kategori, keparahan, atau status tidak valid.';
        }

        $note_id = null;
        if ($error === '' && $note_id_raw !== '') {
            $parsed_note = filter_var($note_id_raw, FILTER_VALIDATE_INT);
            if (!$parsed_note || $parsed_note <= 0) {
                $error = 'Catatan terkait tidak valid.';
            } else {
                $stmt_cek = mysqli_prepare($conn, 'SELECT id FROM notes WHERE id = ? AND user_id = ? LIMIT 1');
                mysqli_stmt_bind_param($stmt_cek, 'ii', $parsed_note, $user_id);
                mysqli_stmt_execute($stmt_cek);
                $cek = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_cek));
                mysqli_stmt_close($stmt_cek);

                if (!$cek) {
                    $error = 'Catatan terkait tidak ditemukan.';
                } else {
                    $note_id = (int) $parsed_note;
                }
            }
        }

        // Cek apakah user mengunggah file baru
        $has_new_upload = isset($_FILES['bukti_gambar'])
            && ($_FILES['bukti_gambar']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

        $uploaded_new = null;
        $final_gambar = $old_gambar;

        if ($error === '' && $has_new_upload) {
            $upload = upload_screenshot($_FILES['bukti_gambar']);
            if ($upload['error'] !== null) {
                $error = $upload['error'];
            } else {
                $uploaded_new = $upload['filename'];
                $final_gambar = $uploaded_new;
            }
        } elseif ($error === '' && $hapus_gambar) {
            $final_gambar = null;
        }

        if ($error === '') {
            $dampak_db = $dampak !== '' ? $dampak : null;
            $solusi_db = $solusi !== '' ? $solusi : null;

            $sql = '
                UPDATE findings
                SET note_id = ?, nama_fitur = ?, lokasi_halaman = ?, kategori = ?, keparahan = ?,
                    masalah = ?, dampak = ?, solusi = ?, bukti_gambar = ?, status = ?
                WHERE id = ? AND user_id = ?
            ';
            try {
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param(
                    $stmt,
                    'isssssssssii',
                    $note_id,
                    $nama_fitur,
                    $lokasi_halaman,
                    $kategori,
                    $keparahan,
                    $masalah,
                    $dampak_db,
                    $solusi_db,
                    $final_gambar,
                    $status,
                    $id,
                    $user_id
                );
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                // Hapus gambar lama hanya setelah UPDATE database sukses
                if ($uploaded_new !== null || $hapus_gambar) {
                    delete_screenshot($old_gambar);
                }

                $_SESSION['flash_success'] = 'Temuan bug berhasil diperbarui.';
                header('Location: ' . BASE_URL . '/findings/detail.php?id=' . $id);
                exit;
            } catch (Throwable $e) {
                // Rollback file baru jika UPDATE gagal agar gambar lama tetap aman
                delete_screenshot($uploaded_new);
                error_log('Update finding gagal: ' . $e->getMessage());
                $error = 'Gagal memperbarui temuan di database.';
            }
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<section class="card">
    <?php if (!$finding): ?>
        <p>Temuan tidak ditemukan.</p>
        <br>
        <a href="<?= esc(BASE_URL) ?>/findings/index.php" class="btn btn-secondary">Kembali</a>
    <?php else: ?>
        <?php if ($error !== ''): ?>
            <div class="alert-error"><?= esc($error) ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= esc(csrf_token()) ?>">

            <label for="note_id">Tautkan ke Catatan Fitur (Opsional)</label>
            <select id="note_id" name="note_id">
                <option value="">Tanpa Tautan Catatan</option>
                <?php foreach ($notes_list as $n): ?>
                    <option value="<?= (int) $n['id'] ?>" <?= ($finding['note_id'] !== null && (int) $finding['note_id'] === (int) $n['id']) ? 'selected' : '' ?>>
                        <?= esc($n['judul'] . ' (' . $n['nama_fitur'] . ')') ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="nama_fitur">Nama Fitur *</label>
            <input type="text" id="nama_fitur" name="nama_fitur" maxlength="100" value="<?= esc($finding['nama_fitur']) ?>" required>

            <label for="lokasi_halaman">Lokasi Halaman / Menu *</label>
            <input type="text" id="lokasi_halaman" name="lokasi_halaman" maxlength="150" value="<?= esc($finding['lokasi_halaman']) ?>" required>

            <label for="kategori">Kategori *</label>
            <select id="kategori" name="kategori" required>
                <?php foreach ($allowed_kategori as $kat): ?>
                    <option value="<?= esc($kat) ?>" <?= $finding['kategori'] === $kat ? 'selected' : '' ?>><?= esc($kat) ?></option>
                <?php endforeach; ?>
            </select>

            <label for="keparahan">Tingkat Keparahan *</label>
            <select id="keparahan" name="keparahan" required>
                <?php foreach ($allowed_keparahan as $kep): ?>
                    <option value="<?= esc($kep) ?>" <?= $finding['keparahan'] === $kep ? 'selected' : '' ?>><?= esc($kep) ?></option>
                <?php endforeach; ?>
            </select>

            <label for="status">Status Analisis *</label>
            <select id="status" name="status" required>
                <?php foreach ($allowed_status as $sts): ?>
                    <option value="<?= esc($sts) ?>" <?= $finding['status'] === $sts ? 'selected' : '' ?>><?= esc($sts) ?></option>
                <?php endforeach; ?>
            </select>

            <label for="masalah">Deskripsi Masalah / Celah *</label>
            <textarea id="masalah" name="masalah" required><?= esc($finding['masalah']) ?></textarea>

            <label for="dampak">Dampak (Opsional)</label>
            <textarea id="dampak" name="dampak"><?= esc($finding['dampak'] ?? '') ?></textarea>

            <label for="solusi">Solusi / Rekomendasi (Opsional)</label>
            <textarea id="solusi" name="solusi"><?= esc($finding['solusi'] ?? '') ?></textarea>

            <?php
            if (!empty($finding['bukti_gambar'])) {
                $safe_file = basename($finding['bukti_gambar']);
                if (is_file(UPLOAD_DIR . $safe_file)):
            ?>
                    <p><strong>Screenshot Saat Ini:</strong></p>
                    <img
                        src="<?= esc(BASE_URL . '/findings/image.php?id=' . (int) $finding['id']) ?>"
                        alt="Screenshot saat ini"
                        class="evidence-img">
                    <label style="font-weight: normal; display: inline-flex; align-items: center; gap: 6px; margin: 10px 0 14px;">
                        <input type="checkbox" name="hapus_gambar" value="1">
                        Hapus screenshot ini
                    </label>
            <?php
                endif;
            }
            ?>

            <label for="bukti_gambar">Ganti / Unggah Screenshot Baru (Opsional — JPG/PNG/WEBP, maks. 2 MB)</label>
            <input type="file" id="bukti_gambar" name="bukti_gambar" accept=".jpg,.jpeg,.png,.webp">

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                <a href="<?= esc(BASE_URL . '/findings/detail.php?id=' . (int) $finding['id']) ?>" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>