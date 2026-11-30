<?php
require_once __DIR__ . '/config/functions.php';

$pageTitle = 'Pakta Integritas Ujian';
$namaSekolah = get_setting('nama_sekolah', 'SMK NEGERI FYJ Channel');
$logoPath = get_setting('logo_path', 'storage/uploads/logo/logo_default.png');
$kopPath = get_setting('kop_image_path', 'assets/img/kop-header.png');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pakta Integritas Ujian - <?= htmlspecialchars($namaSekolah) ?></title>
    <link rel="stylesheet" href="/assets/css/app.css?v=<?= file_exists(__DIR__ . '/assets/css/app.css') ? filemtime(__DIR__ . '/assets/css/app.css') : time() ?>">
    <link rel="stylesheet" href="/assets/css/preview-a4.css?v=<?= file_exists(__DIR__ . '/assets/css/preview-a4.css') ? filemtime(__DIR__ . '/assets/css/preview-a4.css') : time() ?>">
    <link rel="icon" type="image/png" href="/<?= htmlspecialchars($logoPath) ?>">
</head>
<body>

<header class="navbar">
    <div class="navbar-brand">
        <a href="/" class="brand-link">
            <img src="/<?= htmlspecialchars($logoPath) ?>" alt="Logo Sekolah" class="navbar-logo">
            <div class="brand-text">
                <span class="brand-title"><?= htmlspecialchars($namaSekolah) ?></span>
                <span class="brand-subtitle">Generator Pakta Integritas Ujian</span>
            </div>
        </a>
    </div>
    <ul class="nav-links" id="navLinks">
        <li><a href="/" class="nav-link"><i class="bi bi-house"></i> Beranda</a></li>
        <li><a href="/absensi.php" class="nav-link"><i class="bi bi-clipboard-check"></i> Daftar Hadir</a></li>
        <li><a href="/berita-acara.php" class="nav-link"><i class="bi bi-file-earmark-text"></i> Berita Acara</a></li>
        <li><a href="/pakta-integritas.php" class="nav-link active"><i class="bi bi-shield-check"></i> Pakta Integritas</a></li>
        <li><a href="/arsip.php" class="nav-link"><i class="bi bi-archive"></i> Arsip Dokumen</a></li>
        <li><a href="/admin/login.php" class="btn btn-secondary btn-sm"><i class="bi bi-shield-lock"></i> Admin</a></li>
    </ul>
</header>

<div class="container" style="padding-top: 1rem; padding-bottom: 2rem;">
    <?php require __DIR__ . '/includes/pakta-form-component.php'; ?>
</div>

<script src="/assets/js/app.js?v=<?= file_exists(__DIR__ . '/assets/js/app.js') ? filemtime(__DIR__ . '/assets/js/app.js') : time() ?>"></script>
<?= render_public_mobile_nav('pakta') ?>
<?= render_web_version_modal() ?>
</body>
</html>
