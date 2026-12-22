<?php

/**
 * @var mysqli $conn
 */

require_once __DIR__ . '/../includes/auth.php';

$page_title  = 'Temuan Bug';
$active_menu = 'findings';
$user_id     = (int) $_SESSION['user_id'];

$flash_success = $_SESSION['flash_success'] ?? '';
unset($_SESSION['flash_success']);

$allowed_kategori  = ['UI/UX', 'Sistem', 'Keamanan'];
$allowed_keparahan = ['Rendah', 'Sedang', 'Tinggi'];
$allowed_status    = ['Baru', 'Dianalisis', 'Selesai'];

$keyword   = clean_keyword($_GET['q'] ?? '');
$kategori  = in_array($_GET['kategori'] ?? '', $allowed_kategori, true) ? $_GET['kategori'] : '';
$keparahan = in_array($_GET['keparahan'] ?? '', $allowed_keparahan, true) ? $_GET['keparahan'] : '';
$status    = in_array($_GET['status'] ?? '', $allowed_status, true) ? $_GET['status'] : '';
$page      = current_page();

// Bangun WHERE secara dinamis tetapi tetap 100% prepared statement
$conditions = ['user_id = ?'];
$types      = 'i';
$params     = [$user_id];

if ($keyword !== '') {
    $like         = '%' . like_escape($keyword) . '%';
    $conditions[] = '(nama_fitur LIKE ? OR lokasi_halaman LIKE ? OR masalah LIKE ?)';
    $types       .= 'sss';
    array_push($params, $like, $like, $like);
}
if ($kategori !== '') {
    $conditions[] = 'kategori = ?';
    $types       .= 's';
    $params[]     = $kategori;
}
if ($keparahan !== '') {
    $conditions[] = 'keparahan = ?';
    $types       .= 's';
    $params[]     = $keparahan;
}
if ($status !== '') {
    $conditions[] = 'status = ?';
    $types       .= 's';
    $params[]     = $status;
}
$where = implode(' AND ', $conditions);

// Total data untuk pagination
$stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM findings WHERE $where");
mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$total_rows = (int) mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'];
mysqli_stmt_close($stmt);

$total_pages = max(1, (int) ceil($total_rows / PER_PAGE));
$page        = min($page, $total_pages);
$offset      = ($page - 1) * PER_PAGE;

// Data untuk halaman ini
$sql = "
    SELECT id, nama_fitur, lokasi_halaman, kategori, keparahan, status, bukti_gambar, dibuat_pada
    FROM findings
    WHERE $where
    ORDER BY FIELD(keparahan, 'Tinggi', 'Sedang', 'Rendah'), dibuat_pada DESC
    LIMIT ? OFFSET ?
";
$page_params = [...$params, PER_PAGE, $offset];
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, $types . 'ii', ...$page_params);
mysqli_stmt_execute($stmt);
$findings = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

$badge_kat = ['UI/UX' => 'badge-ui', 'Sistem' => 'badge-sistem', 'Keamanan' => 'badge-keamanan'];
$badge_kep = ['Rendah' => 'badge-rendah', 'Sedang' => 'badge-sedang', 'Tinggi' => 'badge-tinggi'];
$badge_sts = ['Baru' => 'badge-baru', 'Dianalisis' => 'badge-dianalisis', 'Selesai' => 'badge-selesai'];

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header findings-page-header">
    <form method="GET" class="filter-bar findings-filter-bar">
        <input type="text" name="q" value="<?= esc($keyword) ?>" placeholder="Cari fitur, lokasi, masalah...">

        <select name="kategori">
            <option value="">Semua Kategori</option>
            <?php foreach ($allowed_kategori as $kat): ?>
                <option value="<?= esc($kat) ?>" <?= $kategori === $kat ? 'selected' : '' ?>><?= esc($kat) ?></option>
            <?php endforeach; ?>
        </select>

        <select name="keparahan">
            <option value="">Semua Keparahan</option>
            <?php foreach ($allowed_keparahan as $kep): ?>
                <option value="<?= esc($kep) ?>" <?= $keparahan === $kep ? 'selected' : '' ?>><?= esc($kep) ?></option>
            <?php endforeach; ?>
        </select>

        <select name="status">
            <option value="">Semua Status</option>
            <?php foreach ($allowed_status as $sts): ?>
                <option value="<?= esc($sts) ?>" <?= $status === $sts ? 'selected' : '' ?>><?= esc($sts) ?></option>
            <?php endforeach; ?>
        </select>

        <button type="submit" class="btn btn-secondary">Filter</button>
        <?php if ($keyword !== '' || $kategori !== '' || $keparahan !== '' || $status !== ''): ?>
            <a href="<?= esc(BASE_URL) ?>/findings/index.php" class="btn btn-secondary">Reset</a>
        <?php endif; ?>
    </form>

    <a href="<?= esc(BASE_URL) ?>/findings/create.php" class="btn btn-primary findings-add-btn">
        <span class="btn-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" focusable="false">
                <path d="M12 5v14M5 12h14" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" />
            </svg>
        </span>
        <span>Tambah Temuan</span>
    </a>
</div>

<?php if ($flash_success !== ''): ?>
    <div class="alert-success"><?= esc($flash_success) ?></div>
<?php endif; ?>

<section class="card">
    <?php if (empty($findings)): ?>
        <p>Belum ada temuan bug yang sesuai filter.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table-stack findings-table">
                <thead>
                    <tr>
                        <th>Fitur &amp; Lokasi</th>
                        <th>Kategori</th>
                        <th>Keparahan</th>
                        <th>Status</th>
                        <th>Bukti</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($findings as $item): ?>
                        <tr>
                            <td data-label="Fitur">
                                <strong><?= esc($item['nama_fitur']) ?></strong><br>
                                <small><?= esc($item['lokasi_halaman']) ?></small>
                            </td>
                            <td data-label="Kategori">
                                <span class="badge <?= esc($badge_kat[$item['kategori']] ?? 'badge-default') ?>">
                                    <?= esc($item['kategori']) ?>
                                </span>
                            </td>
                            <td data-label="Keparahan">
                                <span class="badge <?= esc($badge_kep[$item['keparahan']] ?? 'badge-default') ?>">
                                    <?= esc($item['keparahan']) ?>
                                </span>
                            </td>
                            <td data-label="Status">
                                <span class="badge <?= esc($badge_sts[$item['status']] ?? 'badge-default') ?>">
                                    <?= esc($item['status']) ?>
                                </span>
                            </td>
                            <td data-label="Bukti"><?= !empty($item['bukti_gambar']) ? 'Ada' : '-' ?></td>
                            <td data-label="Aksi" class="findings-actions-cell">
                                <div class="findings-row-actions">
                                    <a href="<?= esc(BASE_URL . '/findings/detail.php?id=' . (int) $item['id']) ?>"
                                        class="btn btn-secondary btn-sm">Lihat</a>
                                    <a href="<?= esc(BASE_URL . '/findings/edit.php?id=' . (int) $item['id']) ?>"
                                        class="btn btn-primary btn-sm">Edit</a>
                                    <form method="POST"
                                        action="<?= esc(BASE_URL . '/findings/delete.php') ?>"
                                        data-confirm
                                        data-confirm-title="Hapus temuan ini?"
                                        data-confirm-message="Temuan beserta screenshot buktinya akan dihapus permanen.">
                                        <input type="hidden" name="csrf_token" value="<?= esc(csrf_token()) ?>">
                                        <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= render_pagination($page, $total_pages, ['q' => $keyword, 'kategori' => $kategori, 'keparahan' => $keparahan, 'status' => $status]) ?>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>