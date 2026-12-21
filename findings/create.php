<?php

/**
 * @var mysqli $conn
 */

require_once __DIR__ . '/../includes/auth.php';

$page_title  = 'Tambah Temuan';
$active_menu = 'findings';
$user_id     = (int) $_SESSION['user_id'];

$allowed_kategori  = ['UI/UX', 'Sistem', 'Keamanan'];
$allowed_keparahan = ['Rendah', 'Sedang', 'Tinggi'];
$allowed_status    = ['Baru', 'Dianalisis', 'Selesai'];

// Ambil daftar notes milik user untuk dropdown tautan opsional
$stmt_notes = mysqli_prepare($conn, 'SELECT id, judul, nama_fitur FROM notes WHERE user_id = ? ORDER BY diperbarui_pada DESC');
mysqli_stmt_bind_param($stmt_notes, 'i', $user_id);
mysqli_stmt_execute($stmt_notes);
$notes_list = mysqli_fetch_all(mysqli_stmt_get_result($stmt_notes), MYSQLI_ASSOC);
mysqli_stmt_close($stmt_notes);

$error          = '';
$note_id        = null;
$nama_fitur     = '';
$lokasi_halaman = '';
$kategori       = 'UI/UX';
$keparahan      = 'Sedang';
$status         = 'Baru';
$masalah        = '';
$dampak         = '';
$solusi         = '';

// Dukungan pre-select note_id saat diklik dari notes/detail.php
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $get_note_id = filter_input(INPUT_GET, 'note_id', FILTER_VALIDATE_INT);
    if ($get_note_id && $get_note_id > 0) {
        $note_id = (int) $get_note_id;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Antisipasi jika file melebihi post_max_size sehingga $_POST ikut dikosongkan PHP
    if (empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        $error = 'Ukuran total unggahan melebihi batas server (post_max_size: ' . ini_get('post_max_size') . ').';
    } else {
        $note_id_raw    = trim($_POST['note_id'] ?? '');
        $nama_fitur     = trim($_POST['nama_fitur'] ?? '');
        $lokasi_halaman = trim($_POST['lokasi_halaman'] ?? '');
        $kategori       = $_POST['kategori'] ?? '';
        $keparahan      = $_POST['keparahan'] ?? '';
        $status         = $_POST['status'] ?? '';
        $masalah        = trim($_POST['masalah'] ?? '');
        $dampak         = trim($_POST['dampak'] ?? '');
        $solusi         = trim($_POST['solusi'] ?? '');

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

        // Validasi note_id opsional dan pastikan milik user yang login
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

        // Baru proses upload setelah seluruh validasi teks lolos
        $uploaded_file = null;
        if ($error === '' && isset($_FILES['bukti_gambar'])) {
            $upload = upload_screenshot($_FILES['bukti_gambar']);
            if ($upload['error'] !== null) {
                $error = $upload['error'];
            } else {
                $uploaded_file = $upload['filename'];
            }
        }

        if ($error === '') {
            $dampak_db = $dampak !== '' ? $dampak : null;
            $solusi_db = $solusi !== '' ? $solusi : null;

            $sql = '
                INSERT INTO findings
                    (user_id, note_id, nama_fitur, lokasi_halaman, kategori, keparahan, masalah, dampak, solusi, bukti_gambar, status)
                VALUES
                    (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ';
            try {
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param(
                    $stmt,
                    'iisssssssss',
                    $user_id,
                    $note_id,
                    $nama_fitur,
                    $lokasi_halaman,
                    $kategori,
                    $keparahan,
                    $masalah,
                    $dampak_db,
                    $solusi_db,
                    $uploaded_file,
                    $status
                );
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                $_SESSION['flash_success'] = 'Temuan bug berhasil ditambahkan.';
                header('Location: ' . BASE_URL . '/findings/index.php');
                exit;
            } catch (Throwable $e) {
                // Rollback file fisik jika simpan ke database gagal
                delete_screenshot($uploaded_file);
                error_log('Insert finding gagal: ' . $e->getMessage());
                $error = 'Gagal menyimpan temuan ke database.';
            }
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<section class="card">
    <?php if ($error !== ''): ?>
        <div class="alert-error"><?= esc($error) ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= esc(csrf_token()) ?>">

        <label for="note_id">Tautkan ke Catatan Fitur (Opsional)</label>
        <select id="note_id" name="note_id">
            <option value="">Tanpa Tautan Catatan</option>
            <?php foreach ($notes_list as $n): ?>
                <option value="<?= (int) $n['id'] ?>" <?= ($note_id !== null && $note_id === (int) $n['id']) ? 'selected' : '' ?>>
                    <?= esc($n['judul'] . ' (' . $n['nama_fitur'] . ')') ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label for="nama_fitur">Nama Fitur *</label>
        <input type="text" id="nama_fitur" name="nama_fitur" maxlength="100" value="<?= esc($nama_fitur) ?>" required>

        <label for="lokasi_halaman">Lokasi Halaman / Menu *</label>
        <input type="text" id="lokasi_halaman" name="lokasi_halaman" maxlength="150"
            placeholder="Contoh: /login.php atau Menu Profil"
            value="<?= esc($lokasi_halaman) ?>" required>

        <label for="kategori">Kategori *</label>
        <select id="kategori" name="kategori" required>
            <?php foreach ($allowed_kategori as $kat): ?>
                <option value="<?= esc($kat) ?>" <?= $kategori === $kat ? 'selected' : '' ?>><?= esc($kat) ?></option>
            <?php endforeach; ?>
        </select>

        <label for="keparahan">Tingkat Keparahan *</label>
        <select id="keparahan" name="keparahan" required>
            <?php foreach ($allowed_keparahan as $kep): ?>
                <option value="<?= esc($kep) ?>" <?= $keparahan === $kep ? 'selected' : '' ?>><?= esc($kep) ?></option>
            <?php endforeach; ?>
        </select>

        <label for="status">Status Analisis *</label>
        <select id="status" name="status" required>
            <?php foreach ($allowed_status as $sts): ?>
                <option value="<?= esc($sts) ?>" <?= $status === $sts ? 'selected' : '' ?>><?= esc($sts) ?></option>
            <?php endforeach; ?>
        </select>

        <label for="masalah">Deskripsi Masalah / Celah *</label>
        <textarea id="masalah" name="masalah" required><?= esc($masalah) ?></textarea>

        <label for="dampak">Dampak (Opsional)</label>
        <textarea id="dampak" name="dampak"><?= esc($dampak) ?></textarea>

        <label for="solusi">Solusi / Rekomendasi (Opsional)</label>
        <textarea id="solusi" name="solusi"><?= esc($solusi) ?></textarea>

        <label for="bukti_gambar">Bukti Screenshot (Opsional — JPG/PNG/WEBP, maks. 2 MB)</label>
        <input type="file" id="bukti_gambar" name="bukti_gambar" accept=".jpg,.jpeg,.png,.webp">

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Simpan Temuan</button>
            <a href="<?= esc(BASE_URL) ?>/findings/index.php" class="btn btn-secondary">Batal</a>
        </div>
    </form>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>