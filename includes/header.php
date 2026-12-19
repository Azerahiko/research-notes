<?php
$page_title = $page_title ?? "Research Notes";
$active_menu = $active_menu ?? "";
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($page_title) ?> - Research Notes</title>
    <link rel="stylesheet" href="<?= esc(BASE_URL) ?>/assets/css/style.css">
</head>

<body>
    <div class="app-layout">
        <?php include __DIR__ . '/sidebar.php'; ?>

        <div class="main-area">
            <header class="topbar no-print">
                <h1 class="topbar-title"><?= esc($page_title) ?></h1>
                <span class="topbar-title-user">Halo, <?= esc($_SESSION['nama'] ?? 'User') ?></span>
            </header>

            <main class="content">
