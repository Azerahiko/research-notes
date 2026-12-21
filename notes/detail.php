<?php

/**
 * @var mysqli $conn
 */

require_once __DIR__ . '/../includes/auth.php';

$page_title  = 'Detail Catatan';
$active_menu = 'notes';
$user_id     = (int) $_SESSION['user_id'];

$flash_success = $_SESSION['flash_success'] ?? '';
unset($_SESSION['flash_success']);

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$note = null;

if ($id && $id > 0) {
        $stmt = mysqli_prepare($conn, 'SELECT ' . NOTE_COLUMNS . ' FROM notes WHERE id = ? AND user_id = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 'ii', $id, $user_id);
    mysqli_stmt_execute($stmt);
    $note = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
}

$linked_findings = [];
if ($note) {
    $sql = '
        SELECT id, nama_fitur, kategori, keparahan, status
        FROM findings
        WHERE note_id = ? AND user_id = ?
        ORDER BY dibuat_pada DESC
    ';
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'ii', $id, $user_id);
    mysqli_stmt_execute($stmt);
    $linked_findings = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
} else {
    http_response_code(404);
}

require_once __DIR__ . '/../includes/header.php';
?>

<?php if (!$note): ?>
    <section class="card">
        <p>Catatan tidak ditemukan.</p>
        <br>
        <a href="<?= esc(BASE_URL) ?>/notes/index.php" class="btn btn-secondary">Kembali</a>
    </section>
<?php else: ?>
    <?php if ($flash_success !== ''): ?>
        <div class="alert-success"><?= esc($flash_success) ?></div>
    <?php endif; ?>

    <section class="card">
        <div class="page-header">
            <div>
                <h2><?= esc($note['judul']) ?></h2>
                <small>Fitur: <?= esc($note['nama_fitur']) ?> | Diperbarui: <?= esc(date('d M Y, H:i', strtotime($note['diperbarui_pada']))) ?></small>
            </div>
            <div class="actions">
                <a href="<?= esc(BASE_URL . '/notes/edit.php?id=' . (int) $note['id']) ?>" class="btn btn-primary btn-sm">Edit</a>
                <a href="<?= esc(BASE_URL) ?>/notes/index.php" class="btn btn-secondary btn-sm">Kembali</a>
            </div>
        </div>

        <p><?= nl2br(esc($note['isi_catatan'])) ?></p>
    </section>

    <section class="card">
        <div class="page-header">
            <h3>Temuan Bug Terkait</h3>
            <a href="<?= esc(BASE_URL . '/findings/create.php?note_id=' . (int) $note['id']) ?>" class="btn btn-secondary btn-sm">
                + Catat Temuan dari Note Ini
            </a>
        </div>

        <?php if (empty($linked_findings)): ?>
            <p>Belum ada temuan bug yang ditautkan ke catatan ini.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Fitur</th>
                            <th>Kategori</th>
                            <th>Keparahan</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($linked_findings as $f): ?>
                            <tr>
                                <td><?= esc($f['nama_fitur']) ?></td>
                                <td><?= esc($f['kategori']) ?></td>
                                <td><?= esc($f['keparahan']) ?></td>
                                <td><?= esc($f['status']) ?></td>
                                <td>
                                    <a href="<?= esc(BASE_URL . '/findings/detail.php?id=' . (int) $f['id']) ?>"
                                       class="btn btn-secondary btn-sm">Detail</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>