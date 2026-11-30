<?php
require_once __DIR__ . '/config/functions.php';

$namaSekolah = get_setting('nama_sekolah', 'SMK NEGERI FYJ Channel');
$logoPath = get_setting('logo_path', 'storage/uploads/logo/logo_default.png');
$kopPath = get_setting('kop_image_path', 'assets/img/kop-header.png');

$templates = dbFetchAll("SELECT * FROM template_ujian WHERE aktif = 1 ORDER BY id DESC");
$classes = dbFetchAll("SELECT * FROM kelas WHERE aktif = 1 ORDER BY CASE tingkat WHEN 'X' THEN 1 WHEN 'XI' THEN 2 WHEN 'XII' THEN 3 ELSE 4 END, nama_kelas ASC");
$gurus = dbFetchAll("SELECT * FROM guru WHERE aktif = 1 ORDER BY nama ASC");
$mapels = dbFetchAll("SELECT * FROM mapel WHERE aktif = 1 ORDER BY nama_mapel ASC");

$defaultTpl = $templates[0] ?? [
    'id' => 1,
    'nama_ujian' => 'Sumatif Akhir Semester (SAS) Ganjil',
    'tahun_ajaran' => '2026/2027'
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Hadir & Berita Acara (DHBA) - <?= htmlspecialchars($namaSekolah) ?></title>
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
                <span class="brand-subtitle">Daftar Hadir & Berita Acara Terpadu</span>
            </div>
        </a>
    </div>
    <ul class="nav-links" id="navLinks">
        <li><a href="/" class="nav-link"><i class="bi bi-house"></i> Beranda</a></li>
        <li><a href="/dhba.php" class="nav-link active"><i class="bi bi-file-earmark-diff"></i> DHBA</a></li>
        <li><a href="/pakta-integritas.php" class="nav-link"><i class="bi bi-shield-check"></i> Pakta Integritas</a></li>
        <li><a href="/arsip.php" class="nav-link"><i class="bi bi-archive"></i> Arsip Dokumen</a></li>
        <li><a href="/admin/login.php" class="btn btn-secondary btn-sm"><i class="bi bi-shield-lock"></i> Admin</a></li>
    </ul>
</header>

<div class="container" style="padding-top: 1rem; padding-bottom: 2rem;">
    <?php include __DIR__ . '/includes/dhba-form-component.php'; ?>
</div>

<script src="/assets/js/app.js?v=<?= file_exists(__DIR__ . '/assets/js/app.js') ? filemtime(__DIR__ . '/assets/js/app.js') : time() ?>"></script>

<?= render_public_mobile_nav('dhba') ?>
<?= render_web_version_modal() ?>
</body>
</html>
