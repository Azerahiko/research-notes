<?php

/** 
 * @var mysqli $conn
 */

require_once __DIR__ . '/../includes/auth.php';

$page_title = 'Laporan Analisis';
$active_menu = 'reports';
$user_id = (int) $_SESSION['user_id'];

$allowed_kategori = ['UI/UX', 'Sistem', 'Keamanan'];
$filter_kategori = $_GET['kategori'] ?? '';
if (!in_array($filter_kategori, $allowed_kategori, true)) {
    $filter_kategori = '';
}

if ($filter_kategori !== '') {
    $sql = "
        SELECT " . FINDING_COLUMNS . " FROM findings
        WHERE user_id = ? AND kategori = ?
        ORDER BY FIELD(keparahan, 'Tinggi', 'Sedang', 'Rendah'), dibuat_pada DESC
    ";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'is', $user_id, $filter_kategori);
} else {
    $sql = "
        SELECT " . FINDING_COLUMNS . " FROM findings
        WHERE user_id = ?
        ORDER BY FIELD(kategori, 'UI/UX', 'Sistem', 'Keamanan'), 
                 FIELD(keparahan, 'Tinggi', 'Sedang', 'Rendah'), 
                 dibuat_pada DESC
    ";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'i', $user_id);
}
mysqli_stmt_execute($stmt);
$findings = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

// Pagination hanya membatasi tampilan layar. Semua temuan tetap tersedia untuk mode cetak/PDF.
$total_rows  = count($findings);
$total_pages = max(1, (int) ceil($total_rows / PER_PAGE));
$page        = min(current_page(), $total_pages);
$offset      = ($page - 1) * PER_PAGE;
$page_start  = $total_rows > 0 ? $offset + 1 : 0;
$page_end    = min($offset + PER_PAGE, $total_rows);

$summary = [
    'total' => count($findings),
    'UI/UX' => 0,
    'Sistem' => 0,
    'Keamanan' => 0,
    'Tinggi' => 0,
    'Sedang' => 0,
    'Rendah' => 0,
];
foreach ($findings as $row) {
    $summary[$row['kategori']] = ($summary[$row['kategori']] ?? 0) + 1;
    if ($row['keparahan'] === 'Tinggi') {
        $summary['Tinggi']++;
    }
}

$badge_kat = [
    'UI/UX' => 'badge-ui',
    'Sistem' => 'badge-sistem',
    'Keamanan' => 'badge-keamanan'
];
$badge_kep = [
    'Rendah' => 'badge-rendah',
    'Sedang' => 'badge-sedang',
    'Tinggi' => 'badge-tinggi'
];

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header no-print">
    <form method="GET" class="filter-bar">
        <select name="kategori">
            <option value="">Semua Kategori</option>
            <?php foreach ($allowed_kategori as $kat): ?>
                <option value="<?= esc($kat) ?>" <?= $filter_kategori === $kat ? 'selected' : '' ?>>
                    <?= esc($kat) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-secondary">Terapkan</button>
    </form>

    <button type="button" class="btn btn-primary" onclick="window.print()">
        Cetak / Simpan PDF
    </button>
</div>

<section class="card report-head">
    <h2>Laporan Analisis Aplikasi: <?= esc(TARGET_APP) ?></h2>
    <p>URL Target: <?= esc(TARGET_URL) ?></p>
    <p>Penyusun: <?= esc($_SESSION['nama'] ?? 'User') ?> | Tanggal Cetak: <?= esc(date('d M Y, H:i')) ?> WIB</p>
    <?php if ($filter_kategori !== ''): ?>
        <p>Kategori: <strong><?= esc($filter_kategori) ?></strong></p>
    <?php endif; ?>
</section>

<section class="stats-grid">
    <?php if ($filter_kategori !== ''): ?>
        <div class="stat-card">
            <div class="stat-label">Total Temuan <?= esc($filter_kategori) ?></div>
            <div class="stat-value"><?= $summary['total'] ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Keparahan Tinggi</div>
            <div class="stat-value"><?= $summary['Tinggi'] ?></div>
        </div>
    <?php else: ?>
        <div class="stat-card">
            <div class="stat-label">Total Temuan</div>
            <div class="stat-value"><?= $summary['total'] ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">UI/UX</div>
            <div class="stat-value"><?= $summary['UI/UX'] ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Sistem</div>
            <div class="stat-value"><?= $summary['Sistem'] ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Keamanan</div>
            <div class="stat-value"><?= $summary['Keamanan'] ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Keparahan Tinggi</div>
            <div class="stat-value"><?= $summary['Tinggi'] ?></div>
        </div>
    <?php endif; ?>
</section>

<section class="card report-summary">
    <h3>Daftar Ringkas Temuan</h3>
    <?php if (empty($findings)): ?>
        <p>Tidak ada temuan untuk kategori ini.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Fitur</th>
                        <th>Lokasi</th>
                        <th>Kategori</th>
                        <th>Keparahan</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($findings as $i => $item): ?>
                        <?php $item_page = intdiv($i, PER_PAGE) + 1; ?>
                        <tr class="<?= $item_page !== $page ? 'report-page-hidden' : '' ?>">
                            <td><?= $i + 1 ?></td>
                            <td><?= esc($item['nama_fitur']) ?></td>
                            <td><?= esc($item['lokasi_halaman']) ?></td>
                            <td><?= esc($item['kategori']) ?></td>
                            <td><?= esc($item['keparahan']) ?></td>
                            <td><?= esc($item['status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if ($total_pages > 1): ?>
            <div class="report-pagination-wrap no-print">
                <p class="report-pagination-info">
                    Menampilkan <?= $page_start ?>–<?= $page_end ?> dari <?= $total_rows ?> temuan
                </p>
                <?= render_pagination($page, $total_pages, ['kategori' => $filter_kategori]) ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</section>

<?php foreach ($findings as $i => $item): ?>
    <?php $item_page = intdiv($i, PER_PAGE) + 1; ?>
    <article class="card finding <?= $item_page !== $page ? 'report-page-hidden' : '' ?>">
        <div class="page-header">
            <h3>#<?= $i + 1 ?> — <?= esc($item['nama_fitur']) ?></h3>
            <div>
                <span class="badge <?= esc($badge_kat[$item['kategori']] ?? 'badge-default') ?>">
                    <?= esc($item['kategori']) ?>
                </span>
                <span class="badge <?= esc($badge_kep[$item['keparahan']] ?? 'badge-default') ?>">
                    <?= esc($item['keparahan']) ?>
                </span>
            </div>
        </div>

        <p><strong>Lokasi Halaman:</strong> <?= esc($item['lokasi_halaman']) ?></p>
        <p><strong>Status:</strong> <?= esc($item['status']) ?></p>
        <br>
        <p><strong>Deskripsi Masalah:</strong><br><?= nl2br(esc($item['masalah'])) ?></p>
        <br>
        <p><strong>Dampak:</strong><br><?= $item['dampak'] !== null && $item['dampak'] !== '' ? nl2br(esc($item['dampak'])) : '-' ?></p>
        <br>
        <p><strong>Solusi / Rekomendasi:</strong><br><?= $item['solusi'] !== null && $item['solusi'] !== '' ? nl2br(esc($item['solusi'])) : '-' ?></p>

        <?php
        if (!empty($item['bukti_gambar'])) {
            $safe_file = basename($item['bukti_gambar']);
            $full_path = UPLOAD_DIR . $safe_file;
            if (is_file($full_path)):
        ?>
                <br>
                <p><strong>Bukti Tangkapan Layar:</strong></p>
                <img
                    src="<?= esc(BASE_URL . '/findings/image.php?id=' . (int) $item['id']) ?>"
                    alt="Bukti temuan <?= esc($item['nama_fitur']) ?>"
                    class="evidence-img">
        <?php
            endif;
        }
        ?>
    </article>
<?php endforeach; ?>

<?php if ($total_pages > 1): ?>
    <div class="report-pagination-wrap report-pagination-bottom no-print">
        <?= render_pagination($page, $total_pages, ['kategori' => $filter_kategori]) ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>