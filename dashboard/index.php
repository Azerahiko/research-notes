<?php
require_once __DIR__ . '/../includes/auth.php';

$page_title  = 'Dashboard';
$active_menu = 'dashboard';
$user_id     = (int) $_SESSION['user_id'];

/** @var mysqli $conn */

$stmt = mysqli_prepare($conn, 'SELECT COUNT(*) AS total FROM notes WHERE user_id = ?');
mysqli_stmt_bind_param($stmt, 'i', $user_id);
mysqli_stmt_execute($stmt);
$total_notes = (int) mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'];
mysqli_stmt_close($stmt);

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

<div class="page-header">
    <div>
        <h2>Ringkasan Analisis <?= esc(TARGET_APP) ?></h2>
        <a href="<?= esc(TARGET_URL) ?>" target="_blank" rel="noopener noreferrer">
            <?= esc(TARGET_URL) ?>
        </a>
    </div>
    <div class="actions">
        <a href="<?= esc(BASE_URL) ?>/notes/create.php" class="btn btn-secondary">+ Catatan</a>
        <a href="<?= esc(BASE_URL) ?>/findings/create.php" class="btn btn-primary">+ Temuan Bug</a>
    </div>
</div>

<section class="stats-grid">
    <div class="stat-card">
        <div class="stat-label">Total Catatan</div>
        <div class="stat-value"><?= $total_notes ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Total Temuan</div>
        <div class="stat-value"><?= (int) $stats['total_findings'] ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">UI/UX</div>
        <div class="stat-value"><?= (int) $stats['total_uiux'] ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Sistem</div>
        <div class="stat-value"><?= (int) $stats['total_sistem'] ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Keamanan</div>
        <div class="stat-value"><?= (int) $stats['total_keamanan'] ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Prioritas Tinggi</div>
        <div class="stat-value"><?= (int) $stats['total_tinggi'] ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Selesai Dianalisis</div>
        <div class="stat-value"><?= (int) $stats['total_selesai'] ?></div>
    </div>
</section>

<section class="card">
    <div class="page-header">
        <h3>Temuan Terbaru</h3>
        <a href="<?= esc(BASE_URL) ?>/findings/index.php" class="btn btn-secondary btn-sm">Lihat Semua</a>
    </div>

    <?php if (empty($recent_findings)): ?>
        <p>Belum ada temuan bug yang dicatat.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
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
                            <td><?= esc($item['nama_fitur']) ?></td>
                            <td>
                                <span class="badge <?= esc($badge_kat[$item['kategori']] ?? 'badge-baru') ?>">
                                    <?= esc($item['kategori']) ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge <?= esc($badge_kep[$item['keparahan']] ?? 'badge-baru') ?>">
                                    <?= esc($item['keparahan']) ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge <?= esc($badge_sts[$item['status']] ?? 'badge-baru') ?>">
                                    <?= esc($item['status']) ?>
                                </span>
                            </td>
                            <td><?= esc(date('d M Y', strtotime($item['dibuat_pada']))) ?></td>
                            <td>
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