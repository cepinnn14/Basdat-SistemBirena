<?php
$base = $base ?? '';
$page_title = $page_title ?? 'Sistem Birena';
$flash = get_flash();
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($page_title) ?> - Sistem Birena IPB</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Tambahan Bootstrap Icons untuk ikon sidebar -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="<?= $base ?>assets/css/style.css">
</head>
<body>

<div class="wrapper">
    <!-- Sidebar -->
    <nav class="sidebar" id="sidebar">
        <div class="brand">
            <!-- Logo Birena -->
            <a href="<?= $base ?>index.php" class="brand-link" title="Dashboard">
                <img src="<?= $base ?>assets/img/logo-birena.png" alt="Logo Birena" class="logo-img">
            </a>
        </div>
        <ul class="menu">
            <li>
                <a href="<?= $base ?>index.php" class="<?= ($current_page == 'index.php' && strpos($_SERVER['PHP_SELF'], 'dokumen') === false) ? 'active' : '' ?>" title="Dashboard">
                    <i class="bi bi-grid-1x2"></i> <span class="nav-text">Dashboard</span>
                </a>
            </li>
            <li>
                <a href="<?= $base ?>dokumen/index.php" class="<?= strpos($_SERVER['PHP_SELF'], 'dokumen/index') !== false ? 'active' : '' ?>" title="Manajemen Dokumen">
                    <i class="bi bi-folder2-open"></i> <span class="nav-text">Manajemen Dokumen</span>
                </a>
            </li>
            <li>
                <a href="<?= $base ?>pengurus/index.php" class="<?= strpos($_SERVER['PHP_SELF'], 'pengurus') !== false ? 'active' : '' ?>" title="Daftar Pengurus">
                    <i class="bi bi-people"></i> <span class="nav-text">Daftar Pengurus</span>
                </a>
            </li>
        </ul>
    </nav>

    <!-- Page Content -->
    <div class="main-content" id="main-content">
        <!-- Topbar Minimalis -->
        <div class="topbar">
            <div class="d-flex align-items-center gap-3">
                <!-- Tombol Toggle Sidebar -->
                <button class="btn-toggle" id="sidebarToggle">
                    <i class="bi bi-list"></i>
                </button>
                <div class="breadcrumb"><?= e($page_title) ?></div>
            </div>
            <div class="user-info d-flex align-items-center gap-3">
                <span class="text-muted" style="font-size: 0.85rem;"><?= date('d M Y') ?></span>
                <span class="badge bg-secondary" title="<?= e(akun_login()['username'] ?? '') ?>">Administrator</span>
                <form method="post" action="<?= $base ?>logout.php" class="m-0">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                    <button type="submit" class="btn-logout" title="Keluar">
                        <i class="bi bi-box-arrow-right"></i> <span class="d-none d-sm-inline">Keluar</span>
                    </button>
                </form>
            </div>
        </div>

        <!-- Area Konten -->
        <div class="content-wrapper">
            <?php if ($flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show" role="alert" style="border-radius: 6px;">
                    <?= e($flash['msg'] ?? $flash['message'] ?? '') ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            <?php endif; ?>