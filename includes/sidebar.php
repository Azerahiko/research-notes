<?php
$active_menu = $active_menu ?? '';
?>
<aside class="sidebar no-print">
    <div class="sidebar-brand">
        <h2>Research Notes</h2>
        <small>Target: <?= esc(TARGET_APP) ?></small>
    </div>

    <nav class="sidebar-nav">
        <a href="<?= esc(BASE_URL) ?>/dashboard/index.php"
            class="<?= $active_menu === 'dashboard' ? 'active' : '' ?>">
            Dashboard
        </a>
        <a href="<?= esc(BASE_URL) ?>/notes/index.php"
            class="<?= $active_menu === 'notes' ? 'active' : '' ?>">
            Notes
        </a>
        <a href="<?= esc(BASE_URL) ?>/findings/index.php"
            class="<?= $active_menu === 'findings' ? 'active' : '' ?>">
            Findings
        </a>
        <a href="<?= esc(BASE_URL) ?>/reports/index.php"
            class="<?= $active_menu === 'reports' ? 'active' : '' ?>">
            Laporan PDF
        </a>
    </nav>
    <div class="sidebar-footer">
        <form method="POST" action="<?= esc(BASE_URL . '/logout.php') ?>">
            <input type="hidden" name="csrf_token" value="<?= esc(csrf_token()) ?>">
            <button type="submit" class="btn-logout">Logout</button>
        </form>
    </div>
</aside>