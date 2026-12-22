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

$keyword = clean_keyword($_GET['q'] ?? '');
$page    = current_page();

$where  = 'user_id = ?';
$types  = 'i';
$params = [$user_id];

if ($keyword !== '') {
    $like    = '%' . like_escape($keyword) . '%';
    $where  .= ' AND (judul LIKE ? OR nama_fitur LIKE ? OR isi_catatan LIKE ?)';
    $types  .= 'sss';
    array_push($params, $like, $like, $like);
}

// Total data untuk pagination
$stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM notes WHERE $where");
mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$total_rows = (int) mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'];
mysqli_stmt_close($stmt);

$total_pages = max(1, (int) ceil($total_rows / PER_PAGE));
$page        = min($page, $total_pages);
$offset      = ($page - 1) * PER_PAGE;

// Data untuk halaman ini
$sql = "
    SELECT id, judul, nama_fitur, diperbarui_pada
    FROM notes
    WHERE $where
    ORDER BY diperbarui_pada DESC
    LIMIT ? OFFSET ?
";
$page_params = [...$params, PER_PAGE, $offset];
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, $types . 'ii', ...$page_params);
mysqli_stmt_execute($stmt);
$notes = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <form method="GET" class="filter-bar">
        <input type="text" name="q" value="<?= esc($keyword) ?>" placeholder="Cari judul atau fitur" />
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
            <table class="table-stack">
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
                            <td data-label="Judul"><?= esc($note['judul']) ?></td>
                            <td data-label="Fitur"><?= esc($note['nama_fitur']) ?></td>
                            <td data-label="Diperbarui"><?= esc(date('d M Y, H:i', strtotime($note['diperbarui_pada']))) ?></td>
                            <td data-label="Aksi" class="actions">
                                <a href="<?= esc(BASE_URL . '/notes/detail.php?id=' . (int) $note['id']) ?>"
                                    class="btn btn-secondary btn-sm">Lihat</a>
                                <a href="<?= esc(BASE_URL . '/notes/edit.php?id=' . (int) $note['id']) ?>"
                                    class="btn btn-primary btn-sm">Edit</a>
                                <form method="POST"
                                    action="<?= esc(BASE_URL . '/notes/delete.php') ?>"
                                    data-confirm
                                    data-confirm-title="Hapus catatan ini?"
                                    data-confirm-message="Catatan yang dihapus tidak dapat dipulihkan.">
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
        <?= render_pagination($page, $total_pages, ['q' => $keyword]) ?>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>