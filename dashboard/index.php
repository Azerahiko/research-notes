<?php

/**
 * @var mysqli $conn
 */

require_once __DIR__ . '/../includes/auth.php';

$page_title  = 'Dashboard';
$active_menu = 'dashboard';
$user_id     = (int)$_SESSION['user_id'];

// 1. Hitung total catatan fitur
$stmt = mysqli_prepare($conn, 'SELECT COUNT(*) AS total FROM notes WHERE user_id = ?');
mysqli_stmt_bind_param($stmt, 'i', $user_id);
mysqli_stmt_execute($stmt);
$total_notes = (int) mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'];
mysqli_stmt_close($stmt);

// 2. Ringkasan angka findings dalam 1 query
$sql_stats = "
    SELECT
        COUNT(*) AS total_findings,
        COALESCE(SUM(CASE WHEN kategori = 'UI/UX' THEN 1 ELSE 0 END), 0) AS total_uiux,
        COALESCE(SUM(CASE WHEN kategori = 'Sistem' THEN 1 ELSE 0 END), 0) AS total_sistem,
        COALESCE(SUM(CASE WHEN kategori = 'Keamanan' THEN 1 ELSE 0 END), 0) AS total_keamanan,
        COALESCE(SUM(CASE WHEN keparahan = 'Tinggi' THEN 1 ELSE 0 END), 0) AS total_tinggi,
        COALESCE(SUM(CASE WHEN status = 'Selesai' THEN 1 ELSE 0 END), 0) AS total_selesai
    FROM findings
    WHERE user_id = ?
";
$stmt = mysqli_prepare($conn, $sql_stats);
mysqli_stmt_bind_param($stmt, 'i', $user_id);
mysqli_stmt_execute($stmt);
$stats = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

$total_findings = (int)$stats['total_findings'];
$total_uiux     = (int)$stats['total_uiux'];
$total_sistem   = (int)$stats['total_sistem'];
$total_keamanan = (int)$stats['total_keamanan'];
$total_tinggi   = (int)$stats['total_tinggi'];
$total_selesai  = (int)$stats['total_selesai'];

$pct = function (int $val, int $total): int {
    return $total > 0 ? (int) round(($val / $total) * 100) : 0;
};

// 3. Ambil maksimal 5 temuan terbaru
$sql_recent = '
    SELECT id, nama_fitur, kategori, keparahan, status, dibuat_pada
    FROM findings
    WHERE user_id = ?
    ORDER BY dibuat_pada DESC
    LIMIT 5
';
$stmt = mysqli_prepare($conn, $sql_recent);
mysqli_stmt_bind_param($stmt, 'i', $user_id);
mysqli_stmt_execute($stmt);
$recent_findings = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

$badge_kat = ['UI/UX' => 'badge-ui', 'Sistem' => 'badge-sistem', 'Keamanan' => 'badge-keamanan'];
$badge_kep = ['Rendah' => 'badge-rendah', 'Sedang' => 'badge-sedang', 'Tinggi' => 'badge-tinggi'];
$badge_sts = ['Baru' => 'badge-baru', 'Dianalisis' => 'badge-dianalisis', 'Selesai' => 'badge-selesai'];

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header hero">
    <div>
        <h2><?= esc(TARGET_APP) ?></h2>
        <a href="<?= esc(TARGET_URL) ?>" target="_blank" rel="noopener noreferrer">
            <?= esc(TARGET_URL) ?>
        </a>
    </div>
    <div class="actions">
        <a href="<?= esc(BASE_URL) ?>/notes/create.php" class="btn btn-secondary">Tambah Catatan</a>
        <a href="<?= esc(BASE_URL) ?>/findings/create.php" class="btn btn-primary">Tambah Temuan Bug</a>
    </div>
</div>

<!-- 4 Metrik Utama -->
<section class="kpi-grid">
    <div class="stat-card">
        <div class="stat-label">Catatan</div>
        <div class="stat-value"><?= $total_notes ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Total Temuan</div>
        <div class="stat-value"><?= $total_findings ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Prioritas Tinggi</div>
        <div class="stat-value<?= $total_tinggi > 0 ? ' is-danger' : '' ?>"><?= $total_tinggi ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Selesai</div>
        <div class="stat-value<?= $total_selesai > 0 ? ' is-success' : '' ?>"><?= $total_selesai ?></div>
    </div>
</section>

<!-- 3 Kategori -->
<section class="cat-grid">
    <a href="<?= esc(BASE_URL) ?>/findings/index.php?kategori=UI%2FUX" class="stat-card stat-card-link">
        <div class="stat-top">
            <span class="stat-label">UI/UX</span>
        </div>
        <div class="stat-value"><?= $total_uiux ?></div>
    </a>

    <a href="<?= esc(BASE_URL) ?>/findings/index.php?kategori=Sistem" class="stat-card stat-card-link">
        <div class="stat-top">
            <span class="stat-label">Sistem</span>
        </div>
        <div class="stat-value"><?= $total_sistem ?></div>
    </a>

    <a href="<?= esc(BASE_URL) ?>/findings/index.php?kategori=Keamanan" class="stat-card stat-card-link">
        <div class="stat-top">
            <span class="stat-label">Keamanan</span>
        </div>
        <div class="stat-value"><?= $total_keamanan ?></div>
    </a>
</section>

<!-- Temuan Terbaru -->
<section class="card">
    <div class="page-header">
        <h3><?= empty($recent_findings) ? 'Temuan Terbaru' : count($recent_findings) . ' Temuan Terbaru' ?></h3>
        <a href="<?= esc(BASE_URL) ?>/findings/index.php" class="btn btn-secondary btn-sm">Lihat Semua</a>
    </div>

    <?php if (empty($recent_findings)): ?>
        <p class="empty-inline">Belum ada temuan. <a href="<?= esc(BASE_URL) ?>/findings/create.php">Catat temuan pertama</a>.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table-stack">
                <thead>
                    <tr>
                        <th>Fitur</th>
                        <th>Kategori</th>
                        <th>Keparahan</th>
                        <th>Status</th>
                        <th>Tanggal</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_findings as $item): ?>
                        <tr>
                            <td data-label="Fitur"><strong><?= esc($item['nama_fitur']) ?></strong></td>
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
                            <td data-label="Tanggal"><?= esc(date('d M Y', strtotime($item['dibuat_pada']))) ?></td>
                            <td data-label="Aksi">
                                <a href="<?= esc(BASE_URL . '/findings/detail.php?id=' . (int) $item['id']) ?>"
                                    class="btn btn-secondary btn-sm">Detail</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>