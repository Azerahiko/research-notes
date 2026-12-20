<?php

/**
 * @var mysqli $conn
 */

require_once __DIR__ . '/../includes/auth.php';

$page_title = 'Catatan Fitur';
$active_menu = 'notes';
$user_id = (int) $_SESSION['user_id'];

$flash_success = $_SESSION['flash_success'] ?? '';
unset($_SESSION['flash_success']);

$keyword = trim($_GET['q'] ?? '');

if ($keyword !== '') {
    $like = '%' . $keyword . '%';
    $sql = '
        SELECT id, judul, nama_fitur, diperbarui_pada
        FROM notes
        WHERE user_id = ? AND (judul LIKE ? OR nama_fitur LIKE ? OR isi_catatan LIKE ?)
        ORDER BY diperbarui_pada DESC 
    ';
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'isss', $user_id, $like, $like, $like);
} else {
    $sql = '
        SELECT id, judul, nama_fitur, diperbarui_pada
        FROM notes
        WHERE user_id = ?
        ORDER BY diperbarui_pada DESC 
    ';
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'i', $user_id);
}

mysqli_stmt_execute($stmt);
$notes = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <form method="GET" class="filter-bar">
        <input type="text" name="q" value="<?= esc($keyword) ?> " placeholder="Cari judul atau fitur" />
        <button type="submit" class="btn btn-secondary">Cari</button>
        <?php if ($keyword !== ''): ?>
            <a href="<?= esc(BASE_URL) ?>/notes/index.php" class="btn btn-secondary">Reset</a>
        <?php endif; ?>
    </form>
    <a href="<?= esc(BASE_URL) ?>/notes/create.php" class="btn btn-primary">Tambah Catatan</a>
</div>

<?php if ($flash_success !== ''): ?>
    <div class="alert-success"><?= esc($flash_success) ?></div>
<?php endif; ?>

<section class="card">
    <?php if (empty($notes)): ?>
        <p>Belum ada catatan observasi.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Judul Catatan</th>
                        <th>Nama Fitur</th>
                        <th>Diperbarui</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($notes as $note): ?>
                        <tr>
                            <td><?= esc($note['judul']) ?></td>
                            <td><?= esc($note['nama_fitur']) ?></td>
                            <td><?= esc(date('d M Y, H:i', strtotime($note['diperbarui_pada']))) ?></td>
                            <td class="actions">
                                <a href="<?= esc(BASE_URL . '/notes/detail.php?id=' . (int) $note['id']) ?>"
                                    class="btn btn-secondary btn-sm">Lihat</a>
                                <a href="<?= esc(BASE_URL . '/notes/edit.php?id=' . (int) $note['id']) ?>"
                                    class="btn btn-primary btn-sm">Edit</a>
                                <form method="POST"
                                    action="<?= esc(BASE_URL . '/notes/delete.php') ?>"
                                    onsubmit="return confirm('Hapus catatan ini?');">
                                    <input type="hidden" name="csrf_token" value="<?= esc(csrf_token()) ?>">
                                    <input type="hidden" name="id" value="<?= (int) $note['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>