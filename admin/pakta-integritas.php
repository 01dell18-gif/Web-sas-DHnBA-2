<?php
$pageTitle = 'Formulir Pakta Integritas';
require_once __DIR__ . '/layout_header.php';
?>
<link rel="stylesheet" href="/assets/css/preview-a4.css?v=<?= file_exists(__DIR__ . '/../assets/css/preview-a4.css') ? filemtime(__DIR__ . '/../assets/css/preview-a4.css') : time() ?>">
<style>
@media (min-width: 1024px) {
    .admin-main .split-layout {
        height: auto;
        min-height: 680px;
        align-items: flex-start;
    }
    .admin-main .panel-form {
        height: auto;
        overflow: visible;
    }
    .admin-main .panel-preview {
        position: sticky;
        top: 72px;
        max-height: calc(100vh - 90px);
        overflow-y: auto;
    }
}
</style>

<!-- Page Header Card -->
<div class="page-header-card">
    <div class="page-header-content">
        <div class="page-header-icon-box">
            <i class="bi bi-shield-check"></i>
        </div>
        <div>
            <h1 class="page-header-title">Formulir Pakta Integritas Ujian</h1>
            <p class="page-header-subtitle">
                Buat dan cetak Pakta Integritas resmi untuk Pengawas Ruang maupun Panitia Pelaksana SAS format A4.
            </p>
        </div>
    </div>
    <div class="page-header-actions" style="display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap;">
        <a href="/admin/arsip-pakta.php" class="btn btn-secondary btn-sm">
            <i class="bi bi-archive"></i> <span>Arsip Pakta Integritas</span>
        </a>
        <a href="/admin/template-pakta.php" class="btn btn-secondary btn-sm">
            <i class="bi bi-sliders"></i> <span>Template Pakta</span>
        </a>
    </div>
</div>

<?php require __DIR__ . '/../includes/pakta-form-component.php'; ?>

<?php require_once __DIR__ . '/layout_footer.php'; ?>
