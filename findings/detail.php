<?php

/**
 * @var mysqli $conn
 */

require_once __DIR__ . '/../includes/auth.php';

$page_title  = 'Detail Temuan';
$active_menu = 'findings';
$user_id     = (int) $_SESSION['user_id'];

$flash_success = $_SESSION['flash_success'] ?? '';
unset($_SESSION['flash_success']);

$id      = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$finding = null;

if ($id && $id > 0) {
    $sql = '
        SELECT f.id, f.note_id, f.nama_fitur, f.lokasi_halaman, f.kategori, f.keparahan, f.masalah, f.dampak,
               f.solusi, f.bukti_gambar, f.status, f.dibuat_pada, f.diperbarui_pada, n.judul AS note_judul
        FROM findings f
        LEFT JOIN notes n ON f.note_id = n.id AND n.user_id = ?
        WHERE f.id = ? AND f.user_id = ?
        LIMIT 1
    ';
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'iii', $user_id, $id, $user_id);
    mysqli_stmt_execute($stmt);
    $finding = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
}

if (!$finding) {
    http_response_code(404);
}

$badge_kat = ['UI/UX' => 'badge-ui', 'Sistem' => 'badge-sistem', 'Keamanan' => 'badge-keamanan'];
$badge_kep = ['Rendah' => 'badge-rendah', 'Sedang' => 'badge-sedang', 'Tinggi' => 'badge-tinggi'];
$badge_sts = ['Baru' => 'badge-baru', 'Dianalisis' => 'badge-dianalisis', 'Selesai' => 'badge-selesai'];

require_once __DIR__ . '/../includes/header.php';
?>

<?php if (!$finding): ?>
    <section class="card">
        <p>Temuan tidak ditemukan.</p>
        <br>
        <a href="<?= esc(BASE_URL) ?>/findings/index.php" class="btn btn-secondary">Kembali</a>
    </section>
<?php else: ?>
    <?php if ($flash_success !== ''): ?>
        <div class="alert-success"><?= esc($flash_success) ?></div>
    <?php endif; ?>

    <section class="card">
        <div class="page-header">
            <div>
                <h2><?= esc($finding['nama_fitur']) ?></h2>
                <small>Lokasi: <?= esc($finding['lokasi_halaman']) ?></small>
            </div>
            <div class="actions">
                <a href="<?= esc(BASE_URL . '/findings/edit.php?id=' . (int) $finding['id']) ?>" class="btn btn-primary btn-sm">Edit</a>
                <form method="POST"
                    action="<?= esc(BASE_URL . '/findings/delete.php') ?>"
                    data-confirm
                    data-confirm-title="Hapus temuan ini?"
                    data-confirm-message="Temuan beserta screenshot buktinya akan dihapus permanen.">
                    <input type="hidden" name="csrf_token" value="<?= esc(csrf_token()) ?>">
                    <input type="hidden" name="id" value="<?= (int) $finding['id'] ?>">
                    <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                </form>
                <a href="<?= esc(BASE_URL) ?>/findings/index.php" class="btn btn-secondary btn-sm">Kembali</a>
            </div>
        </div>

        <p>
            <span class="badge <?= esc($badge_kat[$finding['kategori']] ?? 'badge-default') ?>"><?= esc($finding['kategori']) ?></span>
            <span class="badge <?= esc($badge_kep[$finding['keparahan']] ?? 'badge-default') ?>"><?= esc($finding['keparahan']) ?></span>
            <span class="badge <?= esc($badge_sts[$finding['status']] ?? 'badge-default') ?>"><?= esc($finding['status']) ?></span>
        </p>

        <br>
        <p>
            <small>
                Dibuat: <?= esc(date('d M Y, H:i', strtotime($finding['dibuat_pada']))) ?> |
                Diperbarui: <?= esc(date('d M Y, H:i', strtotime($finding['diperbarui_pada']))) ?>
            </small>
        </p>

        <?php if (!empty($finding['note_id']) && !empty($finding['note_judul'])): ?>
            <p>
                <strong>Catatan Asal:</strong>
                <a href="<?= esc(BASE_URL . '/notes/detail.php?id=' . (int) $finding['note_id']) ?>">
                    <?= esc($finding['note_judul']) ?>
                </a>
            </p>
        <?php endif; ?>

        <br>
        <p><strong>Deskripsi Masalah:</strong><br><?= nl2br(esc($finding['masalah'])) ?></p>
        <br>
        <p><strong>Dampak:</strong><br><?= ($finding['dampak'] !== null && $finding['dampak'] !== '') ? nl2br(esc($finding['dampak'])) : '-' ?></p>
        <br>
        <p><strong>Solusi / Rekomendasi:</strong><br><?= ($finding['solusi'] !== null && $finding['solusi'] !== '') ? nl2br(esc($finding['solusi'])) : '-' ?></p>

        <?php
        if (!empty($finding['bukti_gambar'])) {
            $safe_file = basename($finding['bukti_gambar']);
            if (is_file(UPLOAD_DIR . $safe_file)):
        ?>
                <br>
                <p><strong>Bukti Screenshot:</strong></p>
                <img
                    src="<?= esc(BASE_URL . '/findings/image.php?id=' . (int) $finding['id']) ?>"
                    alt="Bukti temuan <?= esc($finding['nama_fitur']) ?>"
                    class="evidence-img">
        <?php
            endif;
        }
        ?>
    </section>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>